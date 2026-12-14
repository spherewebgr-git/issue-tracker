@extends(auth()->check() ? 'layouts.app' : 'layouts.guest')
@section('title', 'Νέο αίτημα')
@section('heading', 'Νέο αίτημα')
@section('content')
<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="card">
            <div class="card-body">
                @if ($guestEmail)
                    <p class="text-muted small mb-4">Υποβολή για <strong>{{ $guestEmail }}</strong>. Μετά την αποστολή θα λάβετε email με ιδιωτικό σύνδεσμο για να παρακολουθείτε το αίτημα. Τα πεδία με * είναι υποχρεωτικά.</p>
                @endif
                <form method="POST" action="{{ $action }}" enctype="multipart/form-data">
                    @csrf
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label" for="title">Τίτλος *</label>
                            <input id="title" name="title" value="{{ old('title') }}" class="form-control" required maxlength="255">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="description">Περιγραφή *</label>
                            <textarea id="description" name="description" rows="6" class="form-control" required maxlength="10000">{{ old('description') }}</textarea>
                        </div>

                        @if ($guestEmail)
                            <div class="visually-hidden" aria-hidden="true">
                                <label for="website">Μην συμπληρώσετε</label>
                                <input id="website" name="website" tabindex="-1" autocomplete="off">
                            </div>
                        @endif

                        <div class="col-md-6">
                            <label class="form-label" for="platform_id">Πλατφόρμα *</label>
                            @if ($platforms->count() === 1)
                                <input type="hidden" name="platform_id" value="{{ $platforms->first()->id }}">
                                <input class="form-control" value="{{ $platforms->first()->name }}" disabled>
                            @else
                                <select id="platform_id" name="platform_id" class="form-select" required>
                                    <option value="">Επιλέξτε</option>
                                    @foreach ($platforms as $p)
                                        <option value="{{ $p->id }}" @selected(old('platform_id') == $p->id)>{{ $p->name }}</option>
                                    @endforeach
                                </select>
                            @endif
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="category_id">Κατηγορία</label>
                            <select id="category_id" name="category_id" class="form-select">
                                <option value="">—</option>
                                @foreach ($categories as $c)
                                    <option value="{{ $c->id }}" @selected(old('category_id') == $c->id)>{{ $c->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        @auth
                            @if ($teams->isNotEmpty())
                                <div class="col-md-6">
                                    <label class="form-label" for="team_id">Ομάδα ορατότητας *</label>
                                    <select id="team_id" name="team_id" class="form-select" required>
                                        @foreach ($teams as $t)
                                            <option value="{{ $t->id }}" @selected(old('team_id') == $t->id)>{{ $t->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                        @endauth

                        <div class="col-12">
                            <label class="form-label" for="url">Σύνδεσμος (URL)</label>
                            <input id="url" type="url" name="url" value="{{ old('url') }}" class="form-control" maxlength="2048" placeholder="https://">
                        </div>

                        <div class="col-12">
                            <label class="form-label" for="attachments">Συνημμένα (screenshots, έως 5 αρχεία, PDF/PNG/JPG/TXT, έως {{ number_format(config('issues.max_upload_kb') / 1024, 0) }} MB το καθένα)</label>
                            <input id="attachments" type="file" name="attachments[]" class="form-control" multiple accept=".pdf,.png,.jpg,.jpeg,.txt">
                        </div>

                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">Υποβολή</button>
                            @if ($guestEmail) <a href="{{ route('home') }}" class="btn btn-link">Ακύρωση</a> @endif
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
