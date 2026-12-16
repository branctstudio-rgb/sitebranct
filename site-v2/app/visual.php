<div class="visual-pin" aria-hidden="true">
<div class="story-art">
<div class="brand-scene">
<?php if($svc===0): ?>
<svg viewBox="0 0 760 640" fill="none" stroke="currentColor" preserveAspectRatio="xMidYMid slice">
<?php for($i=0;$i<19;$i++): ?>
<ellipse cx="380" cy="320" rx="<?=322+$i*8?>" ry="<?=171+$i*7?>" transform="rotate(<?=4-$i*2?> 380 320)" stroke-width=".8"/>
<?php endfor ?>
</svg>
<div class="studio-mark">BRANCT<span>.Tech</span></div>
<?php else: ?>
<svg viewBox="0 0 760 640" preserveAspectRatio="xMidYMid slice" fill="none" stroke="currentColor">
<?php if($project['image']==='kb'): ?>
<?php for($i=0;$i<26;$i++): ?>
<path stroke-width="<?=$i%8===0?1.3:0.65?>" d="M-50 <?=105+12*$i?> Q<?=190+3*$i?> <?=215+6*$i?> <?=293+5*$i?> -40 M810 <?=538-12*$i?> Q<?=570-3*$i?> <?=425-6*$i?> <?=467-5*$i?> 680"/>
<?php endfor ?>
<?php else: ?>
<?php for($i=0;$i<22;$i++): ?>
<path stroke-width="<?=$i%5===0?1.6:0.95?>" transform="translate(380 320) rotate(<?=$i*1.35?>) scale(<?=0.84+0.041*$i?>)" d="M-328 24C-350-95-295-118-243-165S-155-282-41-262S55-231 143-222S267-162 289-91S365 57 312 113S248 151 186 188S88 276 14 255S-87 254-141 226S-205 174-256 156S-317 85-328 24Z"/>
<?php endfor ?>
<?php endif ?>
</svg>
<img class="client-logo" src="<?=$source?>-mark.<?=$project['image']==='kb'?'png':'webp'?>" fetchpriority="high" alt="">
<?php endif ?>
</div>
<svg class="trace" viewBox="0 0 760 640" fill="none" preserveAspectRatio="none">
<path pathLength="1" d="M-25 454 C 190 702,698 659,718 366 S 164 -84,82 191 S 600 677,800 130"/>
<path pathLength="1" d="M-25 474 C 168 711,730 639,714 361 S 152 -63,85 211 S 626 639,800 128"/>
</svg>
<div class="notebook"><div class="lid"><img src="<?=$desktopArt?>-desktop.webp" alt="" decoding="async"></div><i></i></div>
<div class="handset"><img src="<?=$mobileArt?>-phone.webp" alt="" decoding="async"></div>
<div class="chapter-meter"><div><span>01<br>02<br>03</span></div><i></i>03</div>
</div>
</div>
