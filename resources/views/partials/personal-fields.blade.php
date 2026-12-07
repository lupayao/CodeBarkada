{{--
    Birthday, sex and address fields, shared by the Welcome, Profile and adviser Manage pages.
    Needs: $member, $sexes.  Put it inside a <form>.
    Optional: $required (default true). The adviser's form passes false, because they may not know these yet.
--}}
@php($required = $required ?? true)

<div class="row g-3">
    <div class="col-sm-6">
        <label class="form-label" for="birthday">Birthday</label>
        <input id="birthday" name="birthday" type="date" @required($required)
               value="{{ old('birthday', $member->birthday?->format('Y-m-d')) }}" max="{{ now()->subDay()->format('Y-m-d') }}"
               aria-describedby="birthday-help"
               @class(['form-control', 'is-invalid' => $errors->has('birthday')])>
        <div id="birthday-help" class="form-text">Your age is worked out from this.</div>
        @error('birthday')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-sm-6">
        <fieldset>
            <legend class="form-label fs-6">Sex</legend>
            <div class="d-flex gap-4 pt-1">
                @foreach ($sexes as $value => $label)
                    <div class="form-check">
                        <input type="radio" name="sex" id="sex-{{ $value }}" value="{{ $value }}" @required($required)
                               @checked(old('sex', $member->sex) === $value)
                               @class(['form-check-input', 'is-invalid' => $errors->has('sex')])>
                        <label class="form-check-label" for="sex-{{ $value }}">{{ $label }}</label>
                    </div>
                @endforeach
            </div>
            @error('sex')
                <div class="text-danger-emphasis small mt-1">{{ $message }}</div>
            @enderror
        </fieldset>
    </div>

    <div class="col-12">
        <label class="form-label" for="address">Address</label>
        <input id="address" name="address" type="text" maxlength="255" @required($required) autocomplete="street-address"
               value="{{ old('address', $member->address) }}" placeholder="e.g. Purok 3, Brgy. Ampayon, Butuan City"
               @class(['form-control', 'is-invalid' => $errors->has('address')])>
        @error('address')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>
