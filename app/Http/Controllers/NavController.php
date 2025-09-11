<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class NavController extends Controller
{

    public function to(string $block, string $slug)
    {
        // 1) Find the destination checkpoint (must exist, same slug as gallery)
        $dest = DB::table('checkpoints')->where('slug', $slug)->first();
        if (!$dest) {
            // If missing, go to Floor 1 map with a helpful message instead of "back()"
            return redirect()
                ->route('map.show', 'floor1')
                ->with('status', "Destination checkpoint '{$slug}' not found. Add it on the correct floor via /map/coords/{floor}.");
        }

        session([
            'nav.dest_slug' => $slug,
            'nav.dest_name' => $dest->name,
        ]);

        // 2) Ensure we have a current position
        if (!session()->has('nav.current_id')) {
            // Try to use an ENTRANCE on the same floor as the destination
            $fallback = DB::table('checkpoints')
                ->where('floor_id', $dest->floor_id)
                ->where('type', 'entrance')
                ->orderBy('id')
                ->first();

            // If none, try a global 'entrance-f1'
            if (!$fallback) {
                $fallback = DB::table('checkpoints')->where('slug', 'entrance-f1')->first();
            }
            // As a last resort, start at destination (so at least you see a marker)
            if (!$fallback) {
                $fallback = $dest;
            }
            session(['nav.current_id' => $fallback->id]);
        }

        // 3) Open the map of the user's CURRENT floor to draw the route
        $current = DB::table('checkpoints')->find(session('nav.current_id'));
        $floorSlug = DB::table('floors')->where('id', $current->floor_id)->value('slug') ?: 'floor1';

        return redirect()->route('map.show', $floorSlug)->with('status', "Navigation started to {$dest->name}");
    }

    public function qr(string $checkpointSlug)
    {
        $cp = DB::table('checkpoints')->where('slug', $checkpointSlug)->first();
        if (!$cp) abort(404, 'Checkpoint not found');

        session(['nav.current_id' => $cp->id]);

        $floorSlug = DB::table('floors')->where('id', $cp->floor_id)->value('slug') ?? 'floor1';
        return redirect()->route('map.show', $floorSlug)->with('status', "Location updated: {$cp->name}");
    }

    public function clear()
    {
        session()->forget(['nav.dest_slug', 'nav.dest_name', 'nav.current_id']);
        // After clearing, go to the default map so you don't stay on an empty page
        return redirect()->route('map.show', 'floor1')->with('status', 'Navigation cleared');
    }


    public function set(Request $request)
    {
        $slug = $request->input('slug');
        $cp = \DB::table('checkpoints')->where('slug', $slug)->first();
        if (!$cp) {
            return back()->with('status', "Checkpoint '{$slug}' not found.");
        }
        session(['nav.current_id' => $cp->id]);

        $floorSlug = \DB::table('floors')->where('id', $cp->floor_id)->value('slug') ?? 'floor1';
        return redirect()->route('map.show', $floorSlug)->with('status', "Location set: {$cp->name}");
    }

}
