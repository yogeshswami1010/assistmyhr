@if(!empty($files))
    <section class="ats-attachments" aria-label="Attachments">
        <div class="ats-attachments-heading">Attachments <span>{{ count($files) }}</span></div>
        <ul class="ats-attachments-list" role="list">
            @foreach($files as $file)
                <li>
                    <a class="ats-attachment" href="{{ $file['url'] }}" download aria-label="Download {{ $file['name'] }}">
                        <i class="fa-solid fa-file-lines ats-attachment-file" aria-hidden="true"></i>
                        <span class="ats-attachment-name">{{ $file['name'] }}</span>
                        <i class="fa-solid fa-download ats-attachment-download" aria-hidden="true"></i>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
@endif
