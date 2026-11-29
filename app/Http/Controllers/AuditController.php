<?php

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditController extends Controller
{
    public function index(Request $request): View
    {
        $events = AuditEvent::query()->where('corridor_id', $request->user()->corridor_id)
            ->with(['user', 'batch'])->latest('created_at')->paginate(25)->withQueryString();
        return view('audit.index', ['events' => $events]);
    }
}
