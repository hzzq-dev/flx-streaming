<?php

namespace App\Http\Middleware;

use App\Models\ActivityLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LogAdminActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Registra apenas acessos reais de página (ignora requisições internas do Livewire e a própria tela de logs)
        if (
            auth()->check()
            && $request->isMethod('GET')
            && ! $request->header('X-Livewire')
            && ! $request->ajax()
            && ! $request->is('admin/activity-logs*')
        ) {
            ActivityLog::record(
                'admin_visit',
                'Acessou: /' . ltrim($request->path(), '/')
            );
        }

        return $response;
    }
}