<?php

namespace App\Http\Controllers;

use App\Mail\SubmissionConfirmation;
use App\Mail\SubmissionReceived;
use App\Support\FormDefinition;
use App\Support\Turnstile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Throwable;

/**
 * Receives the two website forms and emails them to RFP@gunpaytech.com.
 *
 * Privacy: submissions are never logged. Log lines here carry only the form
 * key and an exception class name, never field values, file names or emails.
 */
class FormSubmissionController extends Controller
{
    public const SUCCESS = "Thanks — we'll be in touch within 1 business day.";

    public const SEND_FAILED = "Sorry, we couldn't send your request. Your entries are still here, so please try again in a minute, or call us at 877-448-6729.";

    public function config(): JsonResponse
    {
        return response()->json([
            'turnstileSiteKey' => config('forms.turnstile.site_key'),
        ])->header('Cache-Control', 'public, max-age=300');
    }

    public function store(Request $request, string $form, Turnstile $turnstile): JsonResponse
    {
        $definition = FormDefinition::find($form);
        abort_if($definition === null, 404);

        // Honeypot: real people never see this field. Pretend it worked.
        if (filled($request->input('website'))) {
            return $this->success();
        }

        $validator = Validator::make($request->all(), $definition->rules(), $definition->messages());

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Please fix the highlighted fields.',
                'errors' => $validator->errors()->toArray(),
            ], 422);
        }

        if (! $turnstile->verify($request->input('cf-turnstile-response'), $request->ip())) {
            return response()->json([
                'message' => "We couldn't confirm this request came from a person. Please try submitting again.",
                'errors' => ['cf-turnstile-response' => ['Verification failed.']],
            ], 422);
        }

        $data = $validator->validated();
        $submittedAt = Carbon::now()->setTimezone(config('forms.timezone'));

        $statement = null;
        if ($definition->hasFileField() && $request->hasFile('statement')) {
            try {
                $statement = $this->storeStatement($request, $submittedAt);
            } catch (Throwable $e) {
                Log::error('Statement upload to private storage failed.', ['form' => $form, 'exception' => $e::class]);

                return response()->json(['message' => self::SEND_FAILED], 502);
            }
        }

        $consent = null;
        if ($c = $definition->consent()) {
            $consent = [
                'text' => $c['text'],
                'at' => $submittedAt,
                'ip' => $request->ip(),
            ];
        }

        try {
            Mail::to(config('forms.recipient'))->send(new SubmissionReceived(
                title: $definition->title(),
                subjectLine: $definition->subject($data),
                sections: $definition->rows($data),
                submittedAt: $submittedAt,
                replyToEmail: $data['email'],
                replyToName: $data['name'] ?? null,
                statement: $statement,
                consent: $consent,
            ));
        } catch (Throwable $e) {
            Log::error('Form notification email failed to send.', ['form' => $form, 'exception' => $e::class]);

            if ($statement) {
                rescue(fn () => Storage::disk(config('forms.statements.disk'))->delete($statement['path']), report: false);
            }

            return response()->json(['message' => self::SEND_FAILED], 502);
        }

        if (config('forms.send_confirmation')) {
            try {
                Mail::to($data['email'])->send(new SubmissionConfirmation($definition->title()));
            } catch (Throwable $e) {
                // The request itself went through, so don't show an error for this.
                Log::warning('Form confirmation email failed to send.', ['form' => $form, 'exception' => $e::class]);
            }
        }

        return $this->success();
    }

    private function success(): JsonResponse
    {
        return response()->json(['ok' => true, 'message' => self::SUCCESS]);
    }

    /**
     * Saves the statement to the private bucket under statements/YYYY-MM-DD/
     * (the date folder is what statements:prune uses) and returns a
     * download link that expires.
     */
    private function storeStatement(Request $request, Carbon $submittedAt): array
    {
        $file = $request->file('statement');
        $disk = Storage::disk(config('forms.statements.disk'));
        $ext = strtolower($file->getClientOriginalExtension());
        $original = FormDefinition::safeFilename($file);

        $path = $disk->putFileAs(
            'statements/'.now('UTC')->format('Y-m-d'),
            $file,
            Str::uuid().'.'.$ext,
            ['visibility' => 'private'],
        );

        if ($path === false) {
            throw new \RuntimeException('putFileAs returned false');
        }

        $expires = now()->addDays((int) config('forms.statements.link_days'));

        return [
            'path' => $path,
            'name' => $original,
            'size' => $file->getSize(),
            'url' => $disk->temporaryUrl($path, $expires, [
                'ResponseContentDisposition' => 'attachment; filename="'.$original.'"',
            ]),
            'expires' => $expires->setTimezone(config('forms.timezone')),
        ];
    }
}
