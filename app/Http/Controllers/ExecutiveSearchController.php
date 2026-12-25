<?php

namespace App\Http\Controllers;

use App\Models\Award;
use App\Models\Business;
use App\Models\ImpactProject;
use App\Models\LeadershipMilestone;
use App\Models\MediaItem;
use App\Models\Mention;
use App\Models\VerifiedClaim;
use Illuminate\Http\Request;

class ExecutiveSearchController extends Controller
{
    /**
     * Perform global site-wide search across businesses, impact projects,
     * leadership milestones, news mentions, media broadcasts, awards, and verified claims.
     */
    public function search(Request $request)
    {
        $q = trim((string) $request->input('q', ''));
        if (mb_strlen($q) > 120) {
            $q = mb_substr($q, 0, 120);
        }

        if ($q === '') {
            return response()->json([
                'query' => '',
                'total_matches' => 0,
                'results' => [
                    'businesses' => [],
                    'projects' => [],
                    'milestones' => [],
                    'news' => [],
                    'media' => [],
                    'awards' => [],
                    'claims' => [],
                ],
            ]);
        }

        $like = '%' . addcslashes($q, '%_\\') . '%';

        $businesses = collect();
        $projects = collect();
        $milestones = collect();
        $news = collect();
        $media = collect();
        $awards = collect();
        $claims = collect();

        try {
            $businesses = Business::where(function ($query) use ($like) {
                $query->where('name', 'like', $like)
                    ->orWhere('industry', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhere('leadership_role', 'like', $like);
            })->orderBy('order_index')->take(8)->get();
        } catch (\Throwable) {
            $businesses = collect();
        }

        try {
            $projects = ImpactProject::where(function ($query) use ($like) {
                $query->where('title', 'like', $like)
                    ->orWhere('category', 'like', $like)
                    ->orWhere('location', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhere('beneficiaries', 'like', $like);
            })->orderBy('order_index')->take(8)->get();
        } catch (\Throwable) {
            $projects = collect();
        }

        try {
            $milestones = LeadershipMilestone::where(function ($query) use ($like) {
                $query->where('title', 'like', $like)
                    ->orWhere('stage', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhere('related_organization', 'like', $like);
            })->orderBy('order_index')->take(8)->get();
        } catch (\Throwable) {
            $milestones = collect();
        }

        try {
            $news = Mention::where('entity_confirmed', true)
                ->where(function ($query) use ($like) {
                    $query->where('title', 'like', $like)
                        ->orWhere('description', 'like', $like)
                        ->orWhere('content', 'like', $like);
                })
                ->orderBy('published_at', 'desc')
                ->take(8)
                ->get(['id', 'title', 'url', 'description', 'importance', 'sentiment', 'published_at']);
        } catch (\Throwable) {
            $news = collect();
        }

        try {
            $media = MediaItem::where(function ($query) use ($like) {
                $query->where('title', 'like', $like)
                    ->orWhere('category', 'like', $like)
                    ->orWhere('platform', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhere('related_topic', 'like', $like);
            })->orderBy('date', 'desc')->take(8)->get();
        } catch (\Throwable) {
            $media = collect();
        }

        try {
            $awards = Award::where(function ($query) use ($like) {
                $query->where('award', 'like', $like)
                    ->orWhere('organization', 'like', $like)
                    ->orWhere('category', 'like', $like)
                    ->orWhere('description', 'like', $like);
            })->orderBy('year', 'desc')->take(8)->get();
        } catch (\Throwable) {
            $awards = collect();
        }

        try {
            $claims = VerifiedClaim::where(function ($query) use ($like) {
                $query->where('claim', 'like', $like)
                    ->orWhere('category', 'like', $like)
                    ->orWhere('details', 'like', $like)
                    ->orWhere('source_name', 'like', $like);
            })->orderBy('verification_date', 'desc')->take(8)->get();
        } catch (\Throwable) {
            $claims = collect();
        }

        $totalMatches =
            $businesses->count()
            + $projects->count()
            + $milestones->count()
            + $news->count()
            + $media->count()
            + $awards->count()
            + $claims->count();

        return response()->json([
            'query' => $q,
            'total_matches' => $totalMatches,
            'results' => [
                'businesses' => $businesses,
                'projects' => $projects,
                'milestones' => $milestones,
                'news' => $news,
                'media' => $media,
                'awards' => $awards,
                'claims' => $claims,
            ],
        ]);
    }
}
