<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MapController extends Controller
{
    public function show(string $slug = 'groundfloor')
    {
        $floor = DB::table('floors')->where('slug', $slug)->first();
        abort_unless($floor, 404);

        $floors = DB::table('floors')->orderBy('sort_order')->get();
        $areas  = DB::table('areas')->where('floor_id', $floor->id)->where('is_active', 1)->orderBy('name')->get();

        $currentCp = null; $destCp = null; $pathIds = [];
        $segmentsByFloor = []; $currentDot = null; $destDot = null;

        $currentId = session('nav.current_id');     // set by QR / manual set / fallback
        $destSlug  = session('nav.dest_slug');      // set by Navigate
        if ($currentId) $currentCp = DB::table('checkpoints')->find($currentId);
        if ($destSlug)  $destCp    = DB::table('checkpoints')->where('slug', $destSlug)->first();

        if ($currentCp) $currentDot = ['x' => $currentCp->x, 'y' => $currentCp->y];
        if ($destCp)    $destDot    = ['x' => $destCp->x,    'y' => $destCp->y];

        // Build graph and segments
        $nodes = collect(); $adj = [];
        if ($currentCp && $destCp) {
            [$nodes, $adj] = $this->buildGraph();
            $pathIds = $this->dijkstra($adj, $currentCp->id, $destCp->id);

            for ($i = 0; $i < count($pathIds) - 1; $i++) {
                $a = $nodes[$pathIds[$i]] ?? null;
                $b = $nodes[$pathIds[$i+1]] ?? null;
                if (!$a || !$b) continue;
                if ($a->floor_id !== $b->floor_id) continue;
                $segmentsByFloor[$a->floor_id] = ($segmentsByFloor[$a->floor_id] ?? []);
                $segmentsByFloor[$a->floor_id][] = "{$a->x},{$a->y} {$b->x},{$b->y}";
            }
        }

        // NEW: figure out the immediate "next step"
        $nextCp = null; $nextInstruction = null;
        if ($currentCp && $destCp && $pathIds) {
            $idx = array_search($currentCp->id, $pathIds, true);
            if ($idx !== false && $idx < count($pathIds) - 1) {
                $nextId = $pathIds[$idx + 1];
                $nextCp = $nodes[$nextId] ?? null;
                if ($nextCp) {
                    if ($nextCp->floor_id !== $currentCp->floor_id) {
                        $nextFloorName = DB::table('floors')->where('id', $nextCp->floor_id)->value('name') ?? 'next floor';
                        $nextInstruction = "Use the stairs/lift to reach {$nextFloorName}, then scan the QR there.";
                    } else {
                        $nextInstruction = "Walk to {$nextCp->name} and scan the QR there.";
                    }
                }
            }
        }

        // NEW: for the "I'm here" dropdown — checkpoints on this floor
        $floorCheckpoints = DB::table('checkpoints')
            ->where('floor_id', $floor->id)
            ->orderBy('name')
            ->get(['slug','name']);

        return view('map.show', compact(
            'floor','floors','areas','segmentsByFloor','currentDot','destDot','currentCp','destCp',
            'nextCp','nextInstruction','floorCheckpoints' // NEW
        ));
    }


    // ----- Helpers: graph + Dijkstra -----
    private function buildGraph(): array
    {
        $nodes = DB::table('checkpoints')->get()->keyBy('id');
        $edges = DB::table('checkpoint_links')->get();

        $adj = [];
        foreach ($edges as $e) {
            if (!isset($nodes[$e->from_id]) || !isset($nodes[$e->to_id])) continue;
            $from = $nodes[$e->from_id];
            $to   = $nodes[$e->to_id];
            $w    = $e->weight ?? $this->euclid($from->x, $from->y, $to->x, $to->y);
            $adj[$e->from_id][] = [$e->to_id, $w];
            if ($e->bidirectional) {
                $adj[$e->to_id][] = [$e->from_id, $w];
            }
        }
        return [$nodes, $adj];
    }

    private function euclid($x1,$y1,$x2,$y2): float
    {
        $dx = $x1 - $x2; $dy = $y1 - $y2;
        return sqrt($dx*$dx + $dy*$dy);
    }

    private function dijkstra(array $adj, int $start, int $goal): array
    {
        $dist  = []; $prev = []; $q = [];
        foreach ($adj as $u => $_) {
            $dist[$u] = INF;
            $prev[$u] = null;
            $q[$u]    = true;
        }
        // ensure start exists even if it has no outgoing edges
        $dist[$start] = 0; $q[$start] = true;

        while (!empty($q)) {
            // pick u in q with smallest dist
            $u = null; $min = INF;
            foreach ($q as $id => $_) {
                if (isset($dist[$id]) && $dist[$id] < $min) { $min = $dist[$id]; $u = $id; }
            }
            if ($u === null) break;
            unset($q[$u]);

            if ($u === $goal) break; // done

            if (!isset($adj[$u])) continue;
            foreach ($adj[$u] as [$v, $w]) {
                $alt = $dist[$u] + $w;
                if (!isset($dist[$v]) || $alt < $dist[$v]) {
                    $dist[$v] = $alt;
                    $prev[$v] = $u;
                    $q[$v] = true; // ensure v is in queue
                }
            }
        }

        // reconstruct
        $path = [];
        $u = $goal;
        if (!isset($prev[$u]) && $u !== $start) {
            return [$start]; // no path found
        }
        while ($u !== null) {
            array_unshift($path, $u);
            $u = $prev[$u] ?? null;
        }
        return $path;
    }

    public function coords(string $slug)
    {
        $floor = \DB::table('floors')->where('slug', $slug)->first();
        abort_unless($floor, 404);

        $checkpoints = \DB::table('checkpoints')
            ->where('floor_id', $floor->id)
            ->orderBy('name')
            ->get(['id','name','slug','x','y','type']);

        return view('map.coords', [
            'floor' => $floor,
            'checkpoints' => $checkpoints,
            // suggestions you’ll see in the name field (edit as you like)
            'suggestions' => match ($slug) {
                'groundfloor' => ['Natural Resources & Economy Gallery'],
                'floor1'      => ['Entrance (F1)','Textile Gallery','Temporary Gallery','Islamic Gallery','Petroleum Gallery','Junction near Information'],
                'floor2'      => ['Craft Gallery','Royal Gallery'],
                'floor3'      => ['History Gallery','Bridge'],
                default       => [],
            },
        ]);
    }


}
