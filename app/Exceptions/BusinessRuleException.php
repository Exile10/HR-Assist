<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BusinessRuleException extends Exception
{
    public function __construct(
        string $message,
        public readonly string $errorCode = 'business_rule_violation',
        public readonly int $statusCode = 422,
    ) {
        parent::__construct($message);
    }

    /**
     * For HTML requests: bounce back to the form with the message as a flash
     * + validation-style error so it renders inside the page's existing
     * error block. For JSON / API: return the structured error envelope.
     */
    public function render(Request $request): Response
    {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => $this->getMessage(),
                'code'    => $this->errorCode,
            ], $this->statusCode);
        }

        // Bounce back with the form values + a top-of-page error toast.
        return back()
            ->withInput($request->except(['password', 'password_confirmation', '_token']))
            ->with('error', $this->getMessage());
    }
}
