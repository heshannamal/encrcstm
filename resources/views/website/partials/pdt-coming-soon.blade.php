<style>
#pdt-coming-soon{box-sizing:border-box;width:min(480px,calc(100% - 32px));max-height:calc(100dvh - 32px);overflow:auto;padding:clamp(24px,5vw,48px);border:1px solid #39434c;border-radius:18px;background:#151b21;color:#f5f3ef;text-align:center;font-family:'Hanken Grotesk',sans-serif;box-shadow:0 24px 80px #0008}
#pdt-coming-soon::backdrop{background:rgba(0,0,0,.72);backdrop-filter:blur(5px)}
#pdt-coming-soon .pdt-x{position:absolute;right:14px;top:14px;border:0;background:transparent;color:inherit;font-size:24px;cursor:pointer}
#pdt-coming-soon .pdt-label{font:700 12px 'Space Mono',monospace;letter-spacing:.14em;color:#ff4268;text-transform:uppercase;margin:0 0 15px}
#pdt-coming-soon h2{font:900 clamp(30px,7vw,48px)/1 'Archivo',sans-serif;text-transform:uppercase;margin:0 0 16px;letter-spacing:-.035em}
#pdt-coming-soon h2 em{font-style:normal;color:#ff4268}
#pdt-coming-soon .pdt-copy{color:#c3c9cf;font-size:16px;line-height:1.5;margin:0 0 26px}
#pdt-coming-soon .pdt-dismiss{font:800 14px 'Archivo',sans-serif;text-transform:uppercase;background:#e70033;color:white;border:0;border-radius:8px;padding:14px 24px;cursor:pointer}
#pdt-coming-soon button:focus-visible{outline:2px solid white;outline-offset:4px}
</style>
<dialog id="pdt-coming-soon" aria-labelledby="pdt-title" aria-describedby="pdt-description">
    <button type="button" class="pdt-x" aria-label="Close" data-pdt-close>×</button>
    <p class="pdt-label">Encore Custom · Design your kit</p>
    <h2 id="pdt-title">Coming <em>soon.</em></h2>
    <p class="pdt-copy" id="pdt-description">Our Product Design Tool is not available yet. Thank you for your patience.</p>
    <button type="button" class="pdt-dismiss" data-pdt-close autofocus>Close</button>
</dialog>
<script>
(function(){
    const dialog=document.getElementById('pdt-coming-soon');
    let trigger=null;
    document.addEventListener('click',function(event){
        const link=event.target.closest('[data-pdt-coming-soon]');
        if(!link)return;
        event.preventDefault();
        if(dialog.open)return;
        trigger=link;
        dialog.showModal();
    });
    dialog.querySelectorAll('[data-pdt-close]').forEach(function(button){
        button.addEventListener('click',function(){dialog.close();});
    });
    dialog.addEventListener('click',function(event){
        if(event.target!==dialog)return;
        const rect=dialog.getBoundingClientRect();
        if(event.clientX<rect.left||event.clientX>rect.right||event.clientY<rect.top||event.clientY>rect.bottom)dialog.close();
    });
    dialog.addEventListener('close',function(){trigger?.focus();trigger=null;});
})();
</script>
