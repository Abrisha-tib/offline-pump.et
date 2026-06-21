<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Route;

abstract class BaseFormRequest extends FormRequest
{
    /**
     * Handle a failed validation attempt.
     * 
     * Override Laravel's default behavior to redirect to specific GET routes
     * instead of using back(), which prevents "Confirm Form Resubmission" dialogs.
     */
    protected function failedValidation(Validator $validator)
    {
        $redirectRoute = $this->getRedirectRoute();
        
        if ($this->expectsJson()) {
            throw new HttpResponseException(
                response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422)
            );
        }

        throw new HttpResponseException(
            redirect()->route($redirectRoute)
                ->withErrors($validator)
                ->withInput()
        );
    }

    /**
     * Get the redirect route for validation failures.
     * Override this in child classes to specify the exact GET route.
     * 
     * @return string
     */
    protected function getRedirectRoute(): string
    {
        // Default: try to infer from current route name
        $currentRoute = Route::currentRouteName();
        
        if ($currentRoute) {
            // Convert 'customers.store' to 'customers.create'
            // Convert 'customers.update' to 'customers.edit'
            // Convert 'customers.import' to 'customers.import'
            return str_replace(['.store', '.update', '.destroy'], ['.create', '.edit', '.index'], $currentRoute);
        }

        // Fallback to home
        return 'home';
    }
}
