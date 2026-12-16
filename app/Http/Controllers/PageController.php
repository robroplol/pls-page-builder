<?php

namespace App\Http\Controllers;

use App\Models\Page;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class PageController extends Controller
{
    /** My Pages: the signed-in user's own pages (everyone). */
    public function index(): View
    {
        $pages = Page::with('user')
            ->where('user_id', auth()->id())
            ->latest()
            ->paginate(15);

        return view('pages.index', [
            'pages' => $pages,
            'heading' => 'My Pages',
            'showOwner' => false,
        ]);
    }

    /** All Pages: every page with its owner (admins only, via the view-all-pages gate). */
    public function all(): View
    {
        $pages = Page::with('user')->latest()->paginate(15);

        return view('pages.index', [
            'pages' => $pages,
            'heading' => 'All Pages',
            'showOwner' => true,
        ]);
    }

    public function create(): View
    {
        return view('pages.create');
    }

    public function edit(Page $page): View
    {
        return view('pages.edit', compact('page'));
    }

    public function show(Page $page): View
    {
        $generatedHtml = $this->htmlGenerator->generate($page);
        return view('pages.show', compact('page', 'generatedHtml'));
    }

    public function destroy(Page $page): RedirectResponse
    {
        $page->forceDelete();
        // Go back to the list the delete came from (All Pages keeps its page number).
        $previous = url()->previous();
        $to = str_starts_with($previous, route('pages.all')) ? $previous : route('home');

        return redirect()->to($to)->with('success', 'Page deleted successfully');
    }
}