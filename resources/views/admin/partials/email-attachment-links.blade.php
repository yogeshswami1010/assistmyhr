@if(!empty($files))
    <section class="ats-attachments" aria-label="Attachments">
        <div class="ats-attachments-heading">Attachments <span>{{ count($files) }}</span></div>
        <ul class="ats-attachments-list" role="list">
            @foreach($files as $file)
                <li>
                    <div class="ats-attachment">
                        <i class="fa-solid fa-file-lines ats-attachment-file" aria-hidden="true"></i>
                        <span class="ats-attachment-name">{{ $file['name'] }}</span>
                        <div class="ats-attachment-actions">
                            @if(!empty($file['preview_url']))
                                <a href="{{ $file['preview_url'] }}" target="_blank" rel="noopener noreferrer" aria-label="Preview {{ $file['name'] }} (opens in a new tab)">Preview</a>
                            @endif
                            <a href="{{ $file['url'] }}" download aria-label="Download {{ $file['name'] }}">Download</a>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
    </section>
@endif
