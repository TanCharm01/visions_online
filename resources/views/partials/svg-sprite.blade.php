{{--
    CS442 Task 1.4 - AI Declaration
    File: resources/views/partials/svg-sprite.blade.php
    AI Contribution: 65% AI-Assisted | 35% Independent Work

    AI-Assisted Sections:
      - What: AI generated the Blade markup, loops, conditionals and Livewire/Alpine bindings
        that turn my prototype screen into a working view.
      - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
        own designs, prototype and written prompts, so that I could spend my time on the
        business rules, design and testing.
      - Implications: the first AI drafts handled the expected path well but missed some edge
        cases (tampered or non-scalar input, double submits, missing ownership checks), so every
        change was reviewed, run against the Pest test suite and tested by hand in the browser
        before it was committed.

    Independent Contribution:
      - What: I specified and drove the UI/UX design, page structure, copy, icons and brand
        look, all from my HTML prototype. I also reviewed, tested and debugged this file by hand
        before each commit.
      - Why: so that the feature matches how the real client, Visions Braid Bar, works, and so
        that I understand, can defend and can maintain every part of the code I submit.
--}}
{{-- Icon and illustration sprite, from prototype/index.html --}}
<svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">
<defs>
<symbol id="i-cart" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 8h14l-1.2 11.2a1 1 0 0 1-1 .8H7.2a1 1 0 0 1-1-.8z"></path><path d="M9 8V6.5a3 3 0 0 1 6 0V8"></path></g></symbol>
<symbol id="i-user" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8.5" r="3.6"></circle><path d="M4.8 20a7.2 7.2 0 0 1 14.4 0"></path></g></symbol>
<symbol id="i-search" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><circle cx="11" cy="11" r="6.5"></circle><path d="m16 16 4 4"></path></g></symbol>
<symbol id="i-menu" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"></path></g></symbol>
<symbol id="i-clock" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><circle cx="12" cy="12" r="8.5"></circle><path d="M12 7.5V12l3 2"></path></g></symbol>
<symbol id="i-check" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5"></path></g></symbol>
<symbol id="i-info" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><circle cx="12" cy="12" r="8.5"></circle><path d="M12 11v5M12 8h.01"></path></g></symbol>
<symbol id="i-upload" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 15V4m0 0L8 8m4-4 4 4"></path><path d="M4.5 14.5v3a2 2 0 0 0 2 2h11a2 2 0 0 0 2-2v-3"></path></g></symbol>
<symbol id="i-cal" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><rect x="4" y="5.5" width="16" height="14.5" rx="2.5"></rect><path d="M4 10h16M8.5 3.5v4M15.5 3.5v4"></path></g></symbol>
<symbol id="i-phone" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><rect x="7" y="3" width="10" height="18" rx="2.5"></rect><path d="M11 18h2"></path></g></symbol>
<symbol id="i-card" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><rect x="3" y="6" width="18" height="13" rx="2.5"></rect><path d="M3 10.5h18M7 15h3"></path></g></symbol>
<symbol id="i-lock" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><rect x="5" y="10.5" width="14" height="9.5" rx="2.5"></rect><path d="M8 10.5V8a4 4 0 0 1 8 0v2.5"></path></g></symbol>
<symbol id="i-grid" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"><rect x="4" y="4" width="6.5" height="6.5" rx="1.5"></rect><rect x="13.5" y="4" width="6.5" height="6.5" rx="1.5"></rect><rect x="4" y="13.5" width="6.5" height="6.5" rx="1.5"></rect><rect x="13.5" y="13.5" width="6.5" height="6.5" rx="1.5"></rect></g></symbol>
<symbol id="i-tag" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" stroke-linecap="round"><path d="M3.5 12.2V4.5a1 1 0 0 1 1-1h7.7l8.3 8.3a1 1 0 0 1 0 1.4l-7 7a1 1 0 0 1-1.4 0z"></path><circle cx="8.2" cy="8.2" r="1.3"></circle></g></symbol>
<symbol id="i-img" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="3.5" y="4.5" width="17" height="15" rx="2.5"></rect><circle cx="9" cy="10" r="1.7"></circle><path d="m4 17 5-4.5 4 3.5 3-2.5 4 3.5"></path></g></symbol>
<symbol id="i-store" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M4 9.5 5.5 4h13L20 9.5M4 9.5a2.7 2.7 0 0 0 5.3 0 2.7 2.7 0 0 0 5.4 0 2.7 2.7 0 0 0 5.3 0M5.5 12.5V20h13v-7.5"></path></g></symbol>
<symbol id="i-pin" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><path d="M12 21s6.5-5.8 6.5-11a6.5 6.5 0 0 0-13 0c0 5.2 6.5 11 6.5 11z"></path><circle cx="12" cy="10" r="2.3"></circle></g></symbol>
<symbol id="i-x" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M6 6l12 12M18 6 6 18"></path></g></symbol>
<symbol id="i-chev" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="m14.5 6-6 6 6 6"></path></g></symbol>
<symbol id="i-home" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M4 11.2 12 4.5l8 6.7V19a1 1 0 0 1-1 1h-4.5v-5.5h-5V20H5a1 1 0 0 1-1-1z"></path></g></symbol>
<symbol id="i-plus" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"><path d="M12 5v14M5 12h14"></path></g></symbol>
<symbol id="i-wallet" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M4.5 7.5h13a2 2 0 0 1 2 2V18a1.5 1.5 0 0 1-1.5 1.5H6.5A2 2 0 0 1 4.5 17.5z"></path><path d="M4.5 7.5 15 4.5v3M15 13.5h4.5"></path></g></symbol>
<symbol id="i-users" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><circle cx="9" cy="8.5" r="3.2"></circle><path d="M3.5 19a5.5 5.5 0 0 1 11 0M16 5.7a3 3 0 0 1 0 5.6M17.5 14.2a5.5 5.5 0 0 1 3 4.8"></path></g></symbol>
<symbol id="i-ig" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.6"><rect x="4" y="4" width="16" height="16" rx="4.5"></rect><circle cx="12" cy="12" r="3.7"></circle><circle cx="16.8" cy="7.2" r=".6" fill="currentColor"></circle></g></symbol>

<g id="g-sL" fill="none" stroke-linecap="round" style="stroke-width:var(--sw,10px)"><path d="M104 176C88 238 98 300 88 378"></path><path d="M111 188C101 250 111 312 103 388"></path><path d="M119 198C113 258 121 322 117 398"></path><path d="M96 168C76 220 80 290 70 352"></path></g>
<g id="g-sW" fill="none" stroke-linecap="round" style="stroke-width:var(--sw,9px)"><path d="M104 176C82 214 122 246 98 286S114 340 92 392"></path><path d="M112 190C92 230 130 262 108 302S122 352 104 398"></path><path d="M96 168C72 210 104 250 82 292S92 340 72 372"></path><path d="M120 200C108 240 134 276 118 316S130 360 120 398"></path></g>

<symbol id="b-body" viewBox="0 0 300 400" preserveAspectRatio="xMidYMax slice">
<path d="M8 400C16 340 78 322 150 318C222 322 284 340 292 400Z" fill="var(--top,#3b2a22)"></path>
<path d="M118 316Q150 356 182 316L174 268H126Z" fill="var(--skin,#7B4B33)"></path>
<path d="M126 290Q150 306 174 290L174 268H126Z" fill="rgba(0,0,0,.16)"></path>
<ellipse cx="150" cy="212" rx="44" ry="56" fill="var(--skin,#7B4B33)"></ellipse>
<path d="M132 208q7 5 14 0M154 208q7 5 14 0" stroke="rgba(30,15,8,.55)" stroke-width="2" fill="none" stroke-linecap="round"></path>
<path d="M141 240q9 6 18 0" stroke="rgba(120,40,30,.85)" stroke-width="3.2" fill="none" stroke-linecap="round"></path>
</symbol>

<symbol id="sym-long" viewBox="0 0 300 400" preserveAspectRatio="xMidYMax slice">
<path d="M92 190C90 110 210 110 208 190L214 340H86Z" fill="var(--hair)"></path>
<use href="#b-body"></use>
<path d="M102 206C96 116 204 116 198 206C194 178 174 164 150 164C126 164 106 178 102 206Z" fill="var(--hair)"></path>
<path d="M150 120V164" stroke="rgba(255,255,255,.3)" stroke-width="2"></path>
<g stroke="var(--hair)"><use href="#g-sL"></use><use href="#g-sL" transform="matrix(-1 0 0 1 300 0)"></use></g>
<g stroke="rgba(255,255,255,.22)" style="stroke-dasharray:2 7"><use href="#g-sL"></use><use href="#g-sL" transform="matrix(-1 0 0 1 300 0)"></use></g>
</symbol>

<symbol id="sym-corn" viewBox="0 0 300 400" preserveAspectRatio="xMidYMax slice">
<path d="M92 190C90 112 210 112 208 190L212 300H88Z" fill="var(--hair)"></path>
<use href="#b-body"></use>
<path d="M102 206C96 116 204 116 198 206C194 178 174 164 150 164C126 164 106 178 102 206Z" fill="var(--hair)"></path>
<g fill="none" stroke="rgba(255,255,255,.4)" stroke-width="1.8" stroke-linecap="round"><path d="M150 120V164"></path><path d="M134 126C126 140 126 154 130 168"></path><path d="M118 134C110 150 110 166 114 182"></path><path d="M106 148C100 164 100 182 102 198"></path><path d="M166 126C174 140 174 154 170 168"></path><path d="M182 134C190 150 190 166 186 182"></path><path d="M194 148C200 164 200 182 198 198"></path></g>
<g stroke="var(--hair)" style="--sw:5.5px"><use href="#g-sL"></use><use href="#g-sL" transform="matrix(-1 0 0 1 300 0)"></use></g>
<g stroke="rgba(255,255,255,.28)" style="--sw:5.5px;stroke-dasharray:1.5 5"><use href="#g-sL"></use><use href="#g-sL" transform="matrix(-1 0 0 1 300 0)"></use></g>
<g fill="var(--bead,none)"><circle cx="88" cy="372" r="5.5"></circle><circle cx="103" cy="384" r="5.5"></circle><circle cx="70" cy="346" r="5.5"></circle><circle cx="212" cy="372" r="5.5"></circle><circle cx="197" cy="384" r="5.5"></circle><circle cx="230" cy="346" r="5.5"></circle><circle cx="150" cy="128" r="4.5"></circle></g>
</symbol>

<symbol id="sym-bun" viewBox="0 0 300 400" preserveAspectRatio="xMidYMax slice">
<circle cx="150" cy="100" r="42" fill="var(--hair)"></circle>
<g fill="none" stroke="rgba(255,255,255,.25)" stroke-width="2"><path d="M118 100a32 32 0 0 1 64 0"></path><path d="M127 92a23 23 0 0 1 46 0"></path><path d="M136 86a14 14 0 0 1 28 0"></path></g>
<path d="M92 190C90 120 210 120 208 190L206 270H94Z" fill="var(--hair)"></path>
<use href="#b-body"></use>
<path d="M102 206C96 120 204 120 198 206C194 178 174 164 150 164C126 164 106 178 102 206Z" fill="var(--hair)"></path>
<g fill="none" stroke="rgba(255,255,255,.4)" stroke-width="1.8" stroke-linecap="round"><path d="M150 112V164"></path><path d="M132 128C124 142 124 156 128 170"></path><path d="M116 138C108 154 108 168 112 184"></path><path d="M168 128C176 142 176 156 172 170"></path><path d="M184 138C192 154 192 168 188 184"></path></g>
<rect x="122" y="120" width="56" height="7" rx="3.5" fill="#C99A52"></rect>
<g stroke="var(--hair)" style="--sw:4px"><path d="M101 196C94 232 98 262 92 292" fill="none" stroke-linecap="round" style="stroke-width:4px"></path><path d="M199 196C206 232 202 262 208 292" fill="none" stroke-linecap="round" style="stroke-width:4px"></path></g>
<g fill="#C99A52"><circle cx="107" cy="236" r="4"></circle><circle cx="193" cy="236" r="4"></circle></g>
</symbol>

<symbol id="sym-twist" viewBox="0 0 300 400" preserveAspectRatio="xMidYMax slice">
<path d="M92 190C90 112 210 112 208 190L214 340H86Z" fill="var(--hair)"></path>
<use href="#b-body"></use>
<path d="M102 206C96 116 204 116 198 206C194 178 174 164 150 164C126 164 106 178 102 206Z" fill="var(--hair)"></path>
<path d="M150 120V164" stroke="rgba(255,255,255,.3)" stroke-width="2"></path>
<g stroke="var(--hair)"><use href="#g-sW"></use><use href="#g-sW" transform="matrix(-1 0 0 1 300 0)"></use></g>
<g stroke="rgba(255,255,255,.26)" style="stroke-dasharray:7 5"><use href="#g-sW"></use><use href="#g-sW" transform="matrix(-1 0 0 1 300 0)"></use></g>
</symbol>

<symbol id="sym-boho" viewBox="0 0 300 400" preserveAspectRatio="xMidYMax slice">
<path d="M88 190C86 108 214 108 212 190L220 350H80Z" fill="var(--hair)"></path>
<use href="#b-body"></use>
<path d="M102 206C96 116 204 116 198 206C194 178 174 164 150 164C126 164 106 178 102 206Z" fill="var(--hair)"></path>
<path d="M150 120V164" stroke="rgba(255,255,255,.3)" stroke-width="2"></path>
<g stroke="var(--hair)"><use href="#g-sL"></use><use href="#g-sL" transform="matrix(-1 0 0 1 300 0)"></use></g>
<g stroke="rgba(255,255,255,.22)" style="stroke-dasharray:2 7"><use href="#g-sL"></use><use href="#g-sL" transform="matrix(-1 0 0 1 300 0)"></use></g>
<g fill="none" stroke="var(--hair)" stroke-width="3" stroke-linecap="round"><path d="M122 200C108 240 136 272 118 318"></path><path d="M178 200C192 240 164 272 182 318"></path><path d="M88 378c-14 4-20 18-10 26"></path><path d="M103 388c-12 6-14 18-4 24"></path><path d="M212 378c14 4 20 18 10 26"></path><path d="M197 388c12 6 14 18 4 24"></path><path d="M70 352c-12 2-18 12-12 20"></path><path d="M230 352c12 2 18 12 12 20"></path></g>
</symbol>
</defs>
</svg>
