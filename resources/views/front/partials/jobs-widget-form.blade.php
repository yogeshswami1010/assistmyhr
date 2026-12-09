@php
    $fields = $form['fields'];
    $labels = ['full_name' => 'Full name', 'email' => 'Email', 'phone' => 'Phone', 'address' => 'Street address', 'city' => 'City', 'zip_code' => 'Postal code', 'dob' => 'Date of birth'];
    $types = ['email' => 'email', 'phone' => 'tel', 'dob' => 'date'];
@endphp
<form class="widget-form" method="post" action="{{ $submitUrl }}" enctype="multipart/form-data">
    @foreach($labels as $name => $label)
        @if($name !== 'dob' || $fields[$name]['required'])
            <label>{{ $label }}
                <input name="{{ $name }}" type="{{ $types[$name] ?? 'text' }}" @required($fields[$name]['required'])>
            </label>
        @endif
    @endforeach
    @if($fields['gender']['required'])
        <label>Gender
            <select name="gender" required><option value="">Select gender</option><option value="female">Female</option><option value="male">Male</option><option value="others">Other</option></select>
        </label>
    @endif
    @if($fields['country']['required'])
        <label>Country
            <select name="country" required><option value="">Select country</option></select>
        </label>
        <label>State or province
            <select name="state" required><option value="">Select state or province</option></select>
        </label>
    @endif
    <label>Resume <input type="file" name="resume" accept=".pdf,.doc,.docx" @required($fields['resume']['required'])></label>
    @if($fields['photo']['required'])
        <label>Photo <input type="file" name="photo" accept=".jpg,.jpeg,.png" required></label>
    @endif
    <label>Cover letter <textarea name="cover_letter" rows="4"></textarea></label>
    @foreach($form['questions'] as $question)
        <label>{{ $question['label'] }}
            @if($question['type'] === 'radio')
                <select name="answer[{{ $question['id'] }}]" @required($question['required'])>
                    <option value="">Select an answer</option>
                    @foreach($question['options'] as $option)
                        <option value="{{ $option }}">{{ $option }}</option>
                    @endforeach
                </select>
            @elseif($question['type'] === 'text')
                <textarea name="answer[{{ $question['id'] }}]" @required($question['required'])></textarea>
            @else
                <input type="file" name="answer[{{ $question['id'] }}]" accept=".pdf,.doc,.docx" @required($question['required'])>
            @endif
        </label>
    @endforeach
    @if($fields['term_agreement']['required'])
        <details><summary>Application terms</summary><p class="widget-details">{{ html_entity_decode(strip_tags($terms ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8') }}</p></details>
        <label><input type="checkbox" name="term_agreement" value="yes" required> I agree to the application terms</label>
    @endif
    <p class="widget-error" role="alert" hidden></p>
    <button type="submit" class="apply">Submit application</button>
</form>
