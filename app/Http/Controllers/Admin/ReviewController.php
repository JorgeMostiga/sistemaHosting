<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ModerateReviewRequest;
use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $status = ReviewStatus::tryFrom((string) $request->query('status', ''));
        $q = trim((string) $request->query('q', ''));

        $reviews = Review::query()
            ->with(['user', 'product'])
            ->when($status, fn ($query) => $query->status($status))
            ->when($q !== '', fn ($query) => $query->where(function ($where) use ($q) {
                $where->where('body', 'like', '%'.$q.'%')
                    ->orWhere('title', 'like', '%'.$q.'%')
                    ->orWhereHas('user', fn ($user) => $user->where('name', 'like', '%'.$q.'%')->orWhere('email', 'like', '%'.$q.'%'));
            }))
            ->orderByRaw("FIELD(status, 'pending', 'approved', 'rejected')")
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $counts = Review::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.reviews.index', [
            'reviews' => $reviews,
            'status' => $status,
            'q' => $q,
            'counts' => $counts,
            'statuses' => ReviewStatus::cases(),
        ]);
    }

    public function updateStatus(ModerateReviewRequest $request, Review $review)
    {
        $status = ReviewStatus::from($request->validated('status'));

        $review->update([
            'status' => $status,
            'admin_note' => $request->validated('admin_note'),
            // Una reseña rechazada nunca queda destacada en portada.
            'is_featured' => $status === ReviewStatus::Approved ? $review->is_featured : false,
        ]);

        return back()->with('success', 'Reseña de '.$review->user?->name.' marcada como «'.$status->label().'».');
    }

    public function feature(Review $review)
    {
        if ($review->status !== ReviewStatus::Approved) {
            return back()->with('error', 'Solo se pueden destacar reseñas aprobadas.');
        }

        $review->update(['is_featured' => ! $review->is_featured]);

        return back()->with('success', $review->is_featured
            ? 'Reseña destacada: aparecerá primero en la portada.'
            : 'Reseña quitada de destacadas.');
    }

    public function destroy(Review $review)
    {
        $review->delete();

        return back()->with('success', 'Reseña eliminada.');
    }
}
