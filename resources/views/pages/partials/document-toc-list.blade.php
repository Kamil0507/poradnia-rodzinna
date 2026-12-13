<ol class="toc__list" role="list">
    @foreach ($outline as $entry)
        <li class="toc__item">
            <a class="toc__link" href="#{{ $entry['id'] }}">{{ $entry['title'] }}</a>
        </li>
    @endforeach
</ol>
