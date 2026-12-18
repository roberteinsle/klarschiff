<?php

namespace App\Http\Controllers;

use App\Models\Shift;
use App\Services\ShiftService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ShiftController extends Controller
{
    /**
     * A cleaner takes an open shift with one tap.
     */
    public function claim(Request $request, Shift $shift, ShiftService $shifts): RedirectResponse
    {
        $user = $request->user();

        // Shifts the cleaner may not take are not theirs to know about.
        abort_unless($user->can('claim', $shift), 404);

        if ($shifts->claim($user, $shift)) {
            return redirect()->route('app.home')
                ->with('status', __('Übernommen. Die Schicht steht in deinem Plan.'));
        }

        $message = $shift->cleaner_id === $user->id
            ? __('Die Schicht gehört schon dir.')
            : __('Diese Schicht ist nicht mehr frei. Jemand anderes war schneller oder sie wurde abgesagt.');

        return redirect()->route('app.home')->with('notice', $message);
    }
}
