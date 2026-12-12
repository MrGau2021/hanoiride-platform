// Everything is drawn locally: no image service, upload or customer-data request.
document.querySelector('#print-sign')?.addEventListener('click',()=>window.print());
document.querySelector('#copy-sign-url')?.addEventListener('click',async()=>{
 const input=document.querySelector('#share-sign-url'),status=document.querySelector('#sign-copy-status');
 try{await navigator.clipboard.writeText(input.value);status.textContent='Đã sao chép link bảng tên. Chưa gửi cho ai.';}
 catch{input.focus();input.select();status.textContent='Chọn Sao chép trên thiết bị để lấy link.';}
});
document.querySelector('#download-sign')?.addEventListener('click',async event=>{
 const button=event.currentTarget,status=document.querySelector('#sign-export-status');
 button.disabled=true;status.textContent='Preparing your print image…';
 try{
  await document.fonts.ready;
  const canvas=document.createElement('canvas');canvas.width=2480;canvas.height=1754;
  const ctx=canvas.getContext('2d');if(!ctx)throw new Error('Canvas unavailable');
  ctx.fillStyle='#f8f6f0';ctx.fillRect(0,0,canvas.width,canvas.height);
  ctx.fillStyle='#101c2c';ctx.textAlign='center';ctx.textBaseline='middle';
  const family='"Be Vietnam Pro", Arial, sans-serif';
  ctx.font='600 58px '+family;ctx.fillText('hanoiride.',1240,190);
  ctx.font='400 30px '+family;ctx.fillText('WELCOME TO VIETNAM',1240,345);
  const name=document.querySelector('#welcome-guest').textContent.trim();
  const wrap=(text,maxWidth)=>{const lines=[];let line='';for(const word of text.split(/\s+/u)){if(ctx.measureText(word).width>maxWidth){if(line){lines.push(line);line='';}for(const char of Array.from(word)){if(line&&ctx.measureText(line+char).width>maxWidth){lines.push(line);line='';}line+=char;}}else if(line&&ctx.measureText(line+' '+word).width>maxWidth){lines.push(line);line=word;}else line+=(line?' ':'')+word;}if(line)lines.push(line);return lines;};
  let size=210,lines=[];
  for(;size>=48;size-=6){ctx.font='500 '+size+'px '+family;lines=wrap(name,2160);if(lines.length<=3&&lines.length*size*1.22<=730)break;}
  lines.forEach((line,i)=>ctx.fillText(line,1240,830+(i-(lines.length-1)/2)*size*1.22));
  const flight=document.querySelector('#welcome-flight')?.textContent.trim();
  if(flight){ctx.font='500 88px '+family;ctx.fillText('FLIGHT  '+flight,1240,1300);}
  ctx.font='400 28px '+family;ctx.fillText('YOUR JOURNEY STARTS HERE.',1240,1500);
  const blob=await new Promise(resolve=>canvas.toBlob(resolve,'image/png'));if(!blob)throw new Error('Export unavailable');
  const url=URL.createObjectURL(blob),link=document.createElement('a');link.href=url;link.download='hanoiride-welcome-sign.png';link.click();setTimeout(()=>URL.revokeObjectURL(url),1500);
  status.textContent='Image downloaded. Open it to print, or use Print / save PDF.';
 }catch{status.textContent='Could not download the image on this device. Use Print / save PDF instead.';}
 finally{button.disabled=false;}
});
