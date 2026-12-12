<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TourLead;
use Illuminate\Http\Request;

class AdminTourLeadController extends Controller
{
    public function index(Request $request)
    {
        $query = TourLead::with('tour');

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhereHas('tour', fn ($tq) => $tq->where('title', 'like', "%{$search}%"));
            });
        }

        $leads = $query->orderByDesc('created_at')->paginate(20)->withQueryString();

        return view('admin.tour_leads.index', compact('leads'));
    }

    public function destroy(Request $request, $id)
    {
        $lead = TourLead::findOrFail($id);
        $lead->delete();

        if ($request->input('redirect_to') === 'tour-bookings') {
            return redirect()->route('admin.tour-bookings.index', ['tab' => 'leads'])
                ->with('success', 'Tour brochure lead deleted successfully!');
        }

        return redirect()->route('admin.tour-leads.index')->with('success', 'Tour lead deleted successfully!');
    }
}
