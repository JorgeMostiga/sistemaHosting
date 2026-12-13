<?php

namespace App\Http\Controllers;

use App\Enums\ReviewStatus;
use App\Http\Requests\StoreReviewRequest;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReviewController extends Controller
{
    /** Página pública /resenas: todas las aprobadas + formulario para clientes. */
    public function index(Request $request)
    {
        return view('reviews.index', [
            'stats' => Review::summary(),
            'reviews' => Review::approved()
                ->with(['user', 'product'])
                ->orderByDesc('is_featured')
                ->orderByDesc('created_at')
                ->paginate(12)
                ->withQueryString(),
            'mine' => $request->user()
                ? $request->user()->reviews()->with('product')->latest()->get()
                : collect(),
            'products' => Product::active()->ordered()->get(['id', 'name']),
        ]);
    }

    public function store(StoreReviewRequest $request)
    {
        // Honeypot: si el campo oculto "website" viene lleno es un bot.
        // Fingimos éxito para no delatar el filtro; no se guarda nada.
        if (trim((string) ($request->validated('website') ?? '')) !== '') {
            return redirect()->route('reviews.index')
                ->with('success', '¡Gracias! Tu reseña fue enviada y se publicará tras la revisión.');
        }

        $data = $request->safe()->except('website');
        $data['user_id'] = $request->user()->id;
        $data['status'] = ReviewStatus::Pending->value;

        DB::transaction(fn () => Review::create($data));

        return redirect()->route('reviews.index')
            ->with('success', '¡Gracias! Tu reseña fue enviada y se publicará tras la revisión del equipo.');
    }
}
