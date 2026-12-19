<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta http-equiv="X-UA-Compatible" content="ie=edge" />
    <title>@yield('title', 'Sistem Manajemen Gudang')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
  </head>
  <body
    x-data="{ page: '@yield('page_id', 'dashboard')', loaded: true, darkMode: false, sidebarToggle: false }"
    x-init="
        darkMode = JSON.parse(localStorage.getItem('darkMode')) ?? false;
        $watch('darkMode', value => localStorage.setItem('darkMode', JSON.stringify(value)))"
    :class="{'dark bg-gray-900': darkMode === true}"
    class="bg-gray-50 font-sans antialiased text-gray-800"
  >
    <!-- Pembungkus Utama -->
    <div class="flex h-screen overflow-hidden">
      
      <!-- Sidebar -->
      @include('layouts.sidebar')

      <!-- Area Konten -->
      <div class="relative flex flex-1 flex-col overflow-x-hidden overflow-y-auto">
        <main id="main-content">
          
          <!-- Header / Navbar -->
          @include('layouts.header')

          <!-- Konten Dinamis Halaman -->
          <div class="mx-auto max-w-screen-2xl p-4 pb-20 md:p-6 md:pb-6">
            @yield('content')
          </div>

        </main>
      </div>
    </div>
  </body>
</html>