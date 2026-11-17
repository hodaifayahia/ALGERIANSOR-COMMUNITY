<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\IssueTokenRequest;
use App\Http\Resources\V1\UserResource;
use App\Models\User;
use App\Support\Api\ApiTokenIssuer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * `POST /api/v1/tokens` and `DELETE /api/v1/tokens/current` (Phase 9 contract §8.3, ADR P9-G): signs a device in
 * (201 with the plain-text bearer token, shown once) and signs it out (the token and its devices are deleted).
 */
class TokenController extends Controller
{
    public function store(IssueTokenRequest $request, ApiTokenIssuer $issuer): JsonResponse
    {
        $token = $issuer->issue(
            $request->email(),
            $request->password(),
            $request->deviceName(),
            $request->code(),
            $request->recoveryCode(),
        );

        /** @var User $user */
        $user = $token->accessToken->tokenable;
        $user->loadMissing(['roles', 'institution', 'media']);

        return response()->json([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $token->accessToken->expires_at?->toIso8601String(),
            'user' => UserResource::make($user)->resolve($request),
        ], Response::HTTP_CREATED);
    }

    public function destroy(Request $request, ApiTokenIssuer $issuer): Response
    {
        /** @var User $user */
        $user = $request->user();

        $issuer->revokeCurrent($user);

        return response()->noContent();
    }
}
