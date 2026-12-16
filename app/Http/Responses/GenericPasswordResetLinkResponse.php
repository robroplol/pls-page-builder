<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;

/**
 * Same answer to the forgot-password form whether or not the email has an account
 * (and whether or not a link was sent recently), so the form can't be used to
 * find out which emails are registered.
 */
class GenericPasswordResetLinkResponse implements FailedPasswordResetLinkRequestResponse, SuccessfulPasswordResetLinkRequestResponse
{
    public const MESSAGE = 'If an account exists for that email address, we have sent a password reset link. It expires in 30 minutes.';

    public function __construct(protected string $status = '') {}

    public function toResponse($request)
    {
        return $request->wantsJson()
            ? new JsonResponse(['message' => __(self::MESSAGE)], 200)
            : back()->with('status', __(self::MESSAGE));
    }
}
