

<header class="custom-header">
  <div class="custom-header__left">
    <span class="custom-header__user">
      Welcome, {{ Auth::user()->name ?? 'Guest' }}
    </span>
  </div>
  <div class="custom-header__right">
    <form action="{{ route('logout') }}" method="POST">
      @csrf
      <button type="submit" class="custom-header__logout-btn">Logout</button>
    </form>
  </div>
</header>
