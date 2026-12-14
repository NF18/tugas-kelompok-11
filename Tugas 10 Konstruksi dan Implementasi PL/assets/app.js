document.addEventListener('DOMContentLoaded',()=>{
 const hero=document.getElementById('heroBarcode');
 if(hero && window.JsBarcode) JsBarcode(hero,'PEOPLE-ATTEND-2026',{format:'CODE128',displayValue:false,lineColor:'#261b3d',width:2,height:48,margin:2});
 const mine=document.getElementById('myBarcode');
 if(mine && window.JsBarcode) JsBarcode(mine,mine.dataset.code,{format:'CODE128',displayValue:true,fontSize:13,lineColor:'#241a39',width:2,height:72,margin:8});
 document.querySelectorAll('[data-table-search]').forEach(input=>{
  input.addEventListener('input',()=>{const q=input.value.toLowerCase();document.querySelectorAll('tbody tr').forEach(row=>row.style.display=row.innerText.toLowerCase().includes(q)?'':'none');});
 });
 const start=document.getElementById('startScanner');
 if(start){
  start.addEventListener('click',async()=>{
   const reader=document.getElementById('reader');
   if(!window.ZXing){reader.innerHTML='<p class="muted">Library scanner belum dapat dimuat. Gunakan input token manual.</p>';return;}
   try{
    const codeReader=new ZXing.BrowserMultiFormatReader();
    start.disabled=true;start.textContent='Kamera berjalan...';
    const devices=await codeReader.listVideoInputDevices();
    if(!devices.length) throw new Error('Kamera tidak ditemukan.');
    await codeReader.decodeFromVideoDevice(devices[0].deviceId,reader,(result,err)=>{
     if(result){codeReader.reset();const form=document.createElement('form');form.method='post';form.innerHTML='<input type="hidden" name="action" value="scan"><input type="hidden" name="barcode_token">';form.querySelector('[name=barcode_token]').value=result.getText();document.body.appendChild(form);form.submit();}
    });
   }catch(err){reader.innerHTML='<div class="reader-placeholder">⚠<span>'+err.message+'</span></div>';start.disabled=false;start.textContent='Coba Lagi';}
  });
 }
});
