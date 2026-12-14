<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Issue;
use App\Models\Platform;
use App\Notifications\ReportStartNotification;
use App\Services\IssueService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Public entry point for reporting an issue without an account.
 *
 * Flow: the guest enters an email on "/" → a signed link is emailed → the link opens the
 * report form for that email only → the submitted issue is queued and a private link is emailed.
 */
class GuestReportController extends Controller
{
    public function __construct(private IssueService $issues)
    {
    }

    /** "/" : signed-in users go to the queue, guests see the email step. */
    public function start(Request $request): View|RedirectResponse
    {
        if ($request->user()) {
            return redirect()->route('issues.index');
        }

        return view('public.start');
    }

    /** Step 1: sends the signed report link. The answer is the same whether or not the email is new. */
    public function sendStartLink(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'website' => ['nullable', 'max:0'], // honeypot
        ]);

        $email = mb_strtolower($data['email']);
        $key = 'report-start-email:'.$email;

        if (! RateLimiter::tooManyAttempts($key, 3)) {
            RateLimiter::hit($key, 3600);

            $expires = now()->addHours(IssueService::REPORT_LINK_HOURS);
            $url = URL::temporarySignedRoute('report.form', $expires, ['email' => $email]);

            Notification::route('mail', $email)->notify(new ReportStartNotification($url));
        }

        return redirect()->route('home')
            ->with('status', 'Αν η διεύθυνση είναι σωστή, θα λάβετε email με σύνδεσμο για να συμπληρώσετε το αίτημα. Ο σύνδεσμος ισχύει για 24 ώρες.');
    }

    /** Step 2: the report form, reachable only through the signed link from the email. */
    public function form(Request $request): View
    {
        $email = mb_strtolower((string) $request->query('email'));
        $expires = CarbonImmutable::createFromTimestamp((int) $request->query('expires'));

        return view('public.report', [
            'guestEmail' => $email,
            'action' => URL::temporarySignedRoute('report.store', $expires, ['email' => $email]),
            'platforms' => Platform::where('is_active', true)->orderBy('name')->get(),
            'categories' => Category::where('is_active', true)->orderBy('name')->get(),
            'teams' => collect(),
        ]);
    }

    /** Step 3: creates the issue for the verified email from the signed link. */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:10000'],
            'platform_id' => ['required', Rule::exists('platforms', 'id')->where('is_active', true)],
            'category_id' => ['nullable', Rule::exists('categories', 'id')->where('is_active', true)],
            'url' => ['nullable', 'url', 'max:2048'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'mimes:pdf,png,jpg,jpeg,txt', 'max:'.config('issues.max_upload_kb')],
            'website' => ['nullable', 'max:0'], // honeypot
        ]);

        $email = mb_strtolower((string) $request->query('email'));

        $key = 'guest-submit-email:'.$email;
        if (RateLimiter::tooManyAttempts($key, 3)) {
            return back()->withInput()->withErrors(['title' => 'Έχετε υποβάλει πολλά αιτήματα με αυτό το email. Δοκιμάστε ξανά σε μία ώρα.']);
        }
        RateLimiter::hit($key, 3600);

        $issue = $this->issues->createFromGuest($email, $data, $request->file('attachments', []));

        return redirect()->route('home')
            ->with('status', "Το αίτημα {$issue->reference} καταχωρίστηκε. Θα λάβετε email με ιδιωτικό σύνδεσμο για να το παρακολουθείτε.");
    }

    /** Signed-in reporters: visible at once, with a team chosen from their own teams. */
    public function create(Request $request): View
    {
        return view('public.report', [
            'guestEmail' => null,
            'action' => route('report.submit'),
            'platforms' => Platform::where('is_active', true)->orderBy('name')->get(),
            'categories' => Category::where('is_active', true)->orderBy('name')->get(),
            'teams' => $request->user()->teams()->orderBy('name')->get(),
        ]);
    }

    public function submit(Request $request): RedirectResponse
    {
        $user = $request->user();

        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:10000'],
            'platform_id' => ['required', Rule::exists('platforms', 'id')->where('is_active', true)],
            'category_id' => ['nullable', Rule::exists('categories', 'id')->where('is_active', true)],
            'url' => ['nullable', 'url', 'max:2048'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'mimes:pdf,png,jpg,jpeg,txt', 'max:'.config('issues.max_upload_kb')],
        ];

        $teamIds = $user->teamIds();
        if ($teamIds !== []) {
            $rules['team_id'] = ['required', Rule::in($teamIds)];
        }

        $data = $request->validate($rules);

        $issue = $this->issues->createFromReporter($user, $data, $request->file('attachments', []));

        return redirect()->route('issues.show', $issue)->with('status', "Το θέμα {$issue->reference} καταχωρίστηκε.");
    }

    public function resendForm(): View
    {
        return view('public.resend');
    }

    /** Sends a new private link for a confirmed guest issue. Same answer every time. */
    public function resend(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'reference' => ['required', 'string', 'max:20'],
        ]);

        $key = 'guest-resend-email:'.mb_strtolower($data['email']);
        if (RateLimiter::tooManyAttempts($key, 3)) {
            return back()->withErrors(['email' => 'Πολλές αιτήσεις. Δοκιμάστε ξανά σε μία ώρα.']);
        }
        RateLimiter::hit($key, 3600);

        $issue = Issue::where('reference', $data['reference'])
            ->whereRaw('LOWER(guest_email) = ?', [mb_strtolower($data['email'])])
            ->whereNull('reporter_id')
            ->first();

        if ($issue !== null) {
            $this->issues->issueNewAccessLink($issue);
        }

        return redirect()->route('guest.resend')
            ->with('status', 'Αν τα στοιχεία είναι σωστά, θα λάβετε email σε λίγα λεπτά.');
    }
}
