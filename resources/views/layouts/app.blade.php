<!doctype html>
<html lang="id" :class="{ 'dark': darkMode }">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta http-equiv="X-UA-Compatible" content="ie=edge" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>@yield('title', 'Sistem Manajemen Gudang')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
  </head>
  <body
    x-data="{
      page: @js($__env->yieldContent('page_id', 'dashboard')),
      loaded: true,
      darkMode: false,
      sidebarToggle: false
    }"
    x-init="
      try {
        darkMode = JSON.parse(localStorage.getItem('darkMode') ?? 'false') === true;
      } catch (e) {
        darkMode = false;
      }
      document.documentElement.classList.toggle('dark', darkMode);
      $watch('darkMode', value => {
        const active = Boolean(value);
        document.documentElement.classList.toggle('dark', active);
        try {
          localStorage.setItem('darkMode', JSON.stringify(active));
        } catch (e) {}
      });
    "
    @keydown.escape.window="sidebarToggle = false"
    :class="{ 'dark bg-gray-900 text-gray-100': darkMode === true }"
    class="bg-gray-50 font-sans antialiased text-gray-800"
  >
    <a
      href="#main-content"
      class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[10000] focus:rounded-xl focus:bg-blue-600 focus:px-4 focus:py-2 focus:text-xs focus:font-semibold focus:text-white"
    >
      Langsung ke konten utama
    </a>

    <!-- Pembungkus Utama -->
    <div class="flex h-screen overflow-hidden">

      <!-- Sidebar -->
      @include('layouts.sidebar')

      <!-- Area Konten -->
      <div
        @scroll.passive="window.dispatchEvent(new CustomEvent('wms-close-pickers'))"
        class="relative flex flex-1 flex-col overflow-x-hidden overflow-y-auto"
      >
        <main id="main-content" tabindex="-1">

          <!-- Header / Navbar -->
          @include('layouts.header')

          <!-- Konten Dinamis Halaman -->
          <div class="mx-auto max-w-screen-2xl p-4 pb-20 md:p-6 md:pb-6">
            @yield('content')
          </div>

        </main>
      </div>
    </div>

    @stack('scripts')
  </body>
</html>