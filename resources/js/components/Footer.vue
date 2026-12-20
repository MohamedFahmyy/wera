<template>
    <div class="relative overflow-hidden bg-primary-50 dark:bg-slate-800 bg-cover bg-center bg-no-repeat"
        :style="master.footerBgImage ? { backgroundImage: `url(${master.footerBgImage})` } : {}">
        <!-- Default decoration (waves + dot grids), drawn with the theme colours so it follows the theme -->
        <div v-if="!master.footerBgImage" class="absolute inset-0 pointer-events-none" aria-hidden="true">
            <svg class="absolute bottom-0 left-0 w-full h-48 sm:h-64 text-primary-100 dark:text-primary opacity-100 dark:opacity-10"
                viewBox="0 0 1440 320" preserveAspectRatio="none">
                <path fill="currentColor"
                    d="M0,250 C160,300 320,300 480,270 C640,240 760,220 900,215 C1060,210 1180,120 1320,100 C1380,92 1420,96 1440,104 L1440,320 L0,320 Z" />
            </svg>
            <svg class="absolute bottom-0 left-0 w-full h-32 sm:h-44 text-primary-200 dark:text-primary opacity-40 dark:opacity-10"
                viewBox="0 0 1440 320" preserveAspectRatio="none">
                <path fill="currentColor"
                    d="M0,200 C120,250 260,300 420,300 C600,300 760,250 960,250 C1120,250 1300,190 1440,150 L1440,320 L0,320 Z" />
            </svg>
            <svg class="absolute top-2 right-4 w-24 h-20 sm:w-32 sm:h-24 text-primary-300 dark:text-primary opacity-60 dark:opacity-30">
                <pattern id="footer-dots-top" width="12" height="12" patternUnits="userSpaceOnUse">
                    <circle cx="2" cy="2" r="1.6" fill="currentColor" />
                </pattern>
                <rect width="100%" height="100%" fill="url(#footer-dots-top)" />
            </svg>
            <svg class="absolute bottom-2 left-2 w-20 h-16 sm:w-28 sm:h-20 text-primary-300 dark:text-primary opacity-60 dark:opacity-30">
                <pattern id="footer-dots-bottom" width="12" height="12" patternUnits="userSpaceOnUse">
                    <circle cx="2" cy="2" r="1.6" fill="currentColor" />
                </pattern>
                <rect width="100%" height="100%" fill="url(#footer-dots-bottom)" />
            </svg>
        </div>
        <!-- Darken an uploaded background image in dark mode so the text stays readable -->
        <div v-if="master.footerBgImage" class="absolute inset-0 bg-slate-900/70 hidden dark:block pointer-events-none"></div>
        <div class="relative z-10">
            <FooterTop />
            <FooterBottom />
        </div>
    </div>
</template>

<script setup>
import FooterTop from './FooterTop.vue';
import FooterBottom from './FooterBottom.vue';
import { useMaster } from '../stores/MasterStore';

const master = useMaster();
</script>
