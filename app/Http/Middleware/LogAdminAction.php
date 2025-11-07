<?php

namespace App\Http\Middleware;

use App\Models\AdminAuditLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class LogAdminAction
{
    /**
     * Handle an incoming request.
     *
     * @param \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response) $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Only log if user is authenticated and request was successful (2xx status)
        if ($request->user() && $response->getStatusCode() >= 200 && $response->getStatusCode() < 300) {
            try {
                $this->logAction($request, $response);
            } catch (\Exception $e) {
                // Silently fail - don't break the request if logging fails
                report($e);
            }
        }

        return $response;
    }

    /**
     * Log the admin action.
     */
    protected function logAction(Request $request, Response $response): void
    {
        $route = $request->route();
        if (!$route) {
            return;
        }

        // Extract action from route name or URI
        $action = $this->extractAction($request);

        // Extract target type and ID from route parameters
        $targetType = null;
        $targetId = null;

        // Try to extract UUID from route parameters
        $routeParams = $route->parameters();
        if (isset($routeParams['uuid'])) {
            $targetId = $routeParams['uuid'];
            // Infer target type from route
            $targetType = $this->inferTargetType($request->path());
        }

        // Prepare metadata
        $metadata = [
            'method'      => $request->method(),
            'path'        => $request->path(),
            'route_name'  => $route->getName(),
            'status_code' => $response->getStatusCode(),
        ];

        // Include request payload for POST/PUT/PATCH (excluding sensitive fields)
        if (in_array($request->method(), ['POST', 'PUT', 'PATCH'])) {
            $payload = $request->except(['password', 'password_confirmation', 'token', 'secret']);
            if (!empty($payload)) {
                $metadata['payload'] = $payload;
            }
        }

        // Create audit log
        AdminAuditLog::log(
            $request->user()->id,
            $action,
            $targetType,
            $targetId,
            $metadata,
            $request->ip(),
            $request->userAgent()
        );
    }

    /**
     * Extract action name from request.
     */
    protected function extractAction(Request $request): string
    {
        $route = $request->route();
        $routeName = $route->getName();

        if ($routeName) {
            // Convert route name to readable action
            // e.g., "admin.users.suspend" -> "users.suspend"
            $action = Str::after($routeName, 'admin.');

            return Str::replace('.', '_', $action);
        }

        // Fallback to method + path
        $method = strtolower($request->method());
        $path = Str::after($request->path(), 'api/v1/admin/');
        $path = Str::slug(Str::replace('/', '_', $path), '_');

        return "{$method}_{$path}";
    }

    /**
     * Infer target type from request path.
     */
    protected function inferTargetType(string $path): ?string
    {
        if (Str::contains($path, 'users')) {
            return 'User';
        }
        if (Str::contains($path, 'payments')) {
            return 'Payment';
        }
        if (Str::contains($path, 'payouts')) {
            return 'PayoutRequest';
        }
        if (Str::contains($path, 'collaborations')) {
            return 'Collaboration';
        }
        if (Str::contains($path, 'plans')) {
            return 'Plan';
        }
        if (Str::contains($path, 'features')) {
            return 'Feature';
        }
        if (Str::contains($path, 'reports')) {
            return 'ContentReport';
        }

        return null;
    }
}
