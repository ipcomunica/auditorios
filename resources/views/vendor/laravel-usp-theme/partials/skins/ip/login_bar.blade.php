@section('skin_styles')
@parent
<style>
    #skin_login_bar {
        display: block;
        background-color: #00519D;
        font-size: 16px;
        color: #FFFFFF;
        padding-top: 5px;
        padding-bottom: 5px;
        margin-bottom: 5px;
    }

    #skin_login_bar .login_logout_link {
        color: #FFFFFF !important;
        text-decoration: none !important;
        font-weight: bold;
        padding-left: 5px;
        padding-right: 10px;
    }
</style>
@endsection

@section('skin_login_bar')
<div class="text-right">
    <span style="float:left"></span>
    @auth
        <i class="fas fa-user"></i> {{ Auth::user()->name }} &nbsp;
        <i class="fas fa-envelope"></i> {{ Auth::user()->email }} &nbsp; |
        @include('laravel-usp-theme::partials.login_bar.logout_link')
    @else
        NÃ£o autenticado
        @if (app()->environment('local'))
            | <a href="{{ route('dev.login') }}" class="login_logout_link">Entrar (Dev)</a>
        @elseif (!config('senhaunica.hideLogin'))
            | @include('laravel-usp-theme::partials.login_bar.login_link')
        @endif
    @endauth
</div>
@endsection
