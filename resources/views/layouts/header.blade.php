<header>
    <div class="bg-light" style="height:80px;place-content:center">
        <div style="display:inline-flex;margin-left:45px;align-items:center">
            @if(request()->route()->uri!=='/')
            <a href="{{ url('/') }}" style="text-decoration:none">
                <iconify-icon icon="mdi:home"></iconify-icon>  Projects
            </a>
            @endif
            <h2 style="position:absolute;left:10%"> Jaldi.com </h2>
        </div>
    </div>
</header>
