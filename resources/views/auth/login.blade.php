<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Iniciar sesión | Capital Humano</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body
    class="login-background relative flex min-h-screen flex-col items-center justify-center overflow-x-hidden bg-[#F7F8FA] px-4 py-8 text-slate-800 sm:px-6 sm:py-10"
    style="--login-background-image: url('{{ asset('blanco_bg_cavi.png') }}')"
>
    <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
        <svg class="hidden h-full w-full sm:block" viewBox="0 0 1440 900" preserveAspectRatio="none" fill="none">
            <defs>
                <clipPath id="left-building"><path d="M0 240L155 405V900H0Z"/></clipPath>
            </defs>
            <path d="M0 26L127 183L0 333Z" fill="#A50912"/>
            <path d="M0 56L104 185L0 307Z" fill="#870711" opacity=".55"/>
            <path d="M0 250L74 164L155 245L155 900H0Z" fill="#E8EBEF" opacity=".48"/>
            <g clip-path="url(#left-building)" stroke="#FFFFFF" stroke-width="2" opacity=".48">
                <path d="M-40 280L160 486M-40 326L160 532M-40 372L160 578M-40 418L160 624M-40 464L160 670M-40 510L160 716M-40 556L160 762M-40 602L160 808M-40 648L160 854"/>
                <path d="M16 220V940M50 220V940M84 220V940M118 220V940"/>
            </g>
            <path d="M0 424L358 0M0 503L421 0" stroke="#B20D18" stroke-width="2"/>
            <path d="M0 443L352 24M0 520L416 22" stroke="#FFFFFF" stroke-width="8" opacity=".52"/>
            <path d="M1440 416L1089 900H1440Z" fill="#A80712"/>
            <path d="M1440 473L1132 900H1440Z" fill="#850710" opacity=".58"/>
            <path d="M1440 387L1050 900" stroke="#D8A0A2" stroke-width="26" opacity=".64"/>
            <path d="M1440 343L1007 900M1440 250L840 900" stroke="#B20D18" stroke-width="2"/>
            <path d="M1440 326L1018 876M1440 233L854 866" stroke="#FFFFFF" stroke-width="8" opacity=".6"/>
            <path d="M1274 900L1440 668V900Z" fill="#70050D" opacity=".35"/>
            <path d="M1203 900L1440 566" stroke="#D22A31" stroke-width="1.5" opacity=".85"/>
            <path d="M141 900L330 665M166 900L353 669" stroke="#B20D18" stroke-width="1.5" opacity=".72"/>
            <path d="M287 0L0 354M1160 0L1440 342" stroke="#FFFFFF" stroke-width="1" opacity=".72"/>
        </svg>
        <svg class="h-full w-full sm:hidden" viewBox="0 0 400 800" preserveAspectRatio="none" fill="none">
            <path d="M0 0L55 76L0 145Z" fill="#A50912"/>
            <path d="M400 510L190 800H400Z" fill="#A80712"/>
            <path d="M400 548L220 800" stroke="#D8A0A2" stroke-width="12" opacity=".65"/>
            <path d="M0 275L160 70M0 315L190 70M400 390L235 620" stroke="#B20D18" stroke-width="1.5" opacity=".65"/>
            <path d="M0 296L155 98M400 414L250 620" stroke="#FFFFFF" stroke-width="5" opacity=".65"/>
        </svg>
    </div>

    <main class="relative z-10 my-auto w-full max-w-[470px] overflow-hidden rounded-2xl border border-white/80 bg-white/90 shadow-[0_28px_80px_-30px_rgba(31,41,55,0.30)] backdrop-blur-sm">
        <div class="absolute left-0 top-0 h-1 w-2/5 rounded-br-full bg-[#B20D18]" aria-hidden="true"></div>
        <div class="px-7 pb-8 pt-7 sm:px-9 sm:pb-9 sm:pt-8">
            <header class="mb-8 text-center">
                <div class="mx-auto mb-3 flex h-24 w-24 items-center justify-center rounded-full border border-slate-100 bg-white shadow-[0_8px_24px_-12px_rgba(15,23,42,0.35)]">
                    <span class="text-[13px] font-bold tracking-tight text-[#B20D18]">GRUPO CAVI</span>
                </div>
                <h1 class="text-[30px] font-semibold leading-tight tracking-tight text-slate-800 sm:text-[32px]">Bienvenido</h1>
                <p class="mt-1.5 text-xs font-semibold tracking-[0.18em] text-slate-700 sm:text-sm">SISTEMA DE INFORMACIÓN</p>
                <p class="mt-1 text-base font-semibold text-[#B20D18] sm:text-[17px]">Gestión del Capital Humano</p>
                <div class="mx-auto mt-4 h-0.5 w-14 rounded-full bg-[#B20D18]" aria-hidden="true"></div>
            </header>

            @if (session('status'))
                <p role="status" class="mb-5 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('status') }}</p>
            @endif

            <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="block text-sm font-medium text-slate-700">Correo electrónico</label>
                    <div class="relative mt-2">
                        <svg class="pointer-events-none absolute left-4 top-1/2 h-[18px] w-[18px] -translate-y-1/2 text-slate-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <circle cx="12" cy="8" r="3.25"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5.5 19a6.5 6.5 0 0 1 13 0"/>
                        </svg>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email') }}"
                            required
                            autofocus
                            autocomplete="username"
                            placeholder="Ingresa tu correo electrónico"
                            @if ($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif
                            class="min-h-[52px] w-full rounded-lg border border-slate-300/90 bg-white/70 py-3 pl-11 pr-4 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 hover:border-slate-400 focus-visible:border-[#A50912] focus-visible:ring-2 focus-visible:ring-[#A50912]/15"
                        >
                    </div>
                    @error('email')
                        <p id="email-error" role="alert" class="mt-2 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-slate-700">Contraseña</label>
                    <div class="relative mt-2">
                        <svg class="pointer-events-none absolute left-4 top-1/2 h-[18px] w-[18px] -translate-y-1/2 text-slate-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <rect x="5.5" y="10" width="13" height="10" rx="2"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.5 10V7a3.5 3.5 0 0 1 7 0v3m-3.5 4v2"/>
                        </svg>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            required
                            autocomplete="current-password"
                            placeholder="Ingresa tu contraseña"
                            @if ($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif
                            class="min-h-[52px] w-full rounded-lg border border-slate-300/90 bg-white/70 py-3 pl-11 pr-14 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 hover:border-slate-400 focus-visible:border-[#A50912] focus-visible:ring-2 focus-visible:ring-[#A50912]/15"
                        >
                        <button
                            type="button"
                            data-password-toggle
                            aria-label="Mostrar contraseña"
                            aria-controls="password"
                            aria-pressed="false"
                            class="absolute inset-y-0 right-0 flex w-12 items-center justify-center rounded-r-lg text-slate-600 transition hover:text-[#A50912] focus-visible:z-10 focus-visible:outline-2 focus-visible:outline-offset-[-3px] focus-visible:outline-[#A50912]"
                        >
                            <svg data-eye-show class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.5-6.25 9.75-6.25S21.75 12 21.75 12s-3.5 6.25-9.75 6.25S2.25 12 2.25 12Z"/>
                                <circle cx="12" cy="12" r="2.75"/>
                            </svg>
                            <svg data-eye-hide class="hidden h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.9 5.9A10.9 10.9 0 0 1 12 5.7c6.25 0 9.75 6.3 9.75 6.3a17.7 17.7 0 0 1-3.1 3.7M6.2 6.2C3.7 8 2.25 12 2.25 12s3.5 6.3 9.75 6.3c1.5 0 2.85-.4 4.05-1"/>
                            </svg>
                        </button>
                    </div>
                    @error('password')
                        <p id="password-error" role="alert" class="mt-2 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <label for="remember" class="flex min-h-8 cursor-pointer items-center gap-2.5 text-xs text-slate-700">
                    <input id="remember" type="checkbox" name="remember" value="1" class="h-[18px] w-[18px] rounded border-slate-300 accent-[#A50912] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#A50912]">
                    Recordarme
                </label>

                <button type="submit" class="flex min-h-[54px] w-full items-center justify-center gap-3 rounded-xl bg-[#A50912] px-4 py-3 text-sm font-semibold text-white shadow-[0_7px_18px_-10px_rgba(165,9,18,0.75)] transition hover:bg-[#8D0710] active:bg-[#76060D] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#A50912]">
                    <span>Iniciar sesión</span>
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12h14m-6-6 6 6-6 6"/>
                    </svg>
                </button>
            </form>
        </div>
        <footer class="border-t border-slate-200/80 px-5 py-4 text-center text-[11px] text-slate-500">
            Capital Humano
        </footer>
    </main>

    <script>
        const passwordToggle = document.querySelector('[data-password-toggle]');
        const passwordInput = document.getElementById('password');

        passwordToggle?.addEventListener('click', () => {
            const isVisible = passwordInput.type === 'text';
            passwordInput.type = isVisible ? 'password' : 'text';
            passwordToggle.setAttribute('aria-label', isVisible ? 'Mostrar contraseña' : 'Ocultar contraseña');
            passwordToggle.setAttribute('aria-pressed', String(!isVisible));
            passwordToggle.querySelector('[data-eye-show]').classList.toggle('hidden', !isVisible);
            passwordToggle.querySelector('[data-eye-hide]').classList.toggle('hidden', isVisible);
        });
    </script>
</body>
</html>
