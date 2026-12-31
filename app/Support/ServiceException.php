<?php

namespace App\Support;

use Illuminate\Http\Request;
use RuntimeException;

/** A business-rule failure that is safe to show to the user. */
class ServiceException extends RuntimeException
{
    public function __construct(string $message, public int $status = 422, public array $extra = [])
    {
        parent::__construct($message);
    }

    public function report(): bool
    {
        return false;
    }

    public function render(Request $request)
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $this->getMessage()] + $this->extra, $this->status);
        }

        return back()->withInput()->with('error', $this->getMessage());
    }
}
