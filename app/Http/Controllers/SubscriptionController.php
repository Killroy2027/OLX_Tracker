<?php

namespace App\Http\Controllers;

use App\Http\Requests\SubscribeRequest;
use App\Services\SubscriptionService;
use Illuminate\Http\JsonResponse;
use App\Exceptions\ServiceException;

class SubscriptionController extends Controller
{
    public function __construct(
        private SubscriptionService $subscriptionService,
    ) {}

    public function subscribe(SubscribeRequest $request): JsonResponse
    {
        try {
            $this->subscriptionService->subscribe(
                $request->validated('url'),
                $request->validated('email'),
            );

            return response()->json([
                'message' => __('messages.subscription.created'),
            ], 201);
        } catch (ServiceException $e) {
            return response()->json([
                'error' => $e->getMessage(),
            ], 422);
        }
    }

    public function confirm(string $token)
    {
        try {
            $subscription = $this->subscriptionService->confirm($token);

            return view('pages.confirmed', [
                'listing' => $subscription->listing,
            ]);
        } catch (ServiceException $e) {
            return response()->view('pages.error', ['error' => $e->getMessage()], 404);
        }
    }

    public function unsubscribe(string $token)
    {
        try {
            $this->subscriptionService->unsubscribe($token);

            return view('pages.unsubscribed');
        } catch (ServiceException $e) {
            return response()->view('pages.error', ['error' => $e->getMessage()], 404);
        }
    }
}
