@if(!empty($files))
    <ul style="margin:8px 0;padding-left:18px;overflow-wrap:anywhere">
        @foreach($files as $file)
            <li><a href="{{ $file['url'] }}" download style="color:inherit;text-decoration:underline">{{ $file['name'] }}</a></li>
        @endforeach
    </ul>
@endif
