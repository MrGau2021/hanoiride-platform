'use strict';
const d5Feedback = text => { const node=document.querySelector('#d5-feedback'); if(node){node.textContent=text;node.scrollIntoView({block:'nearest'});} };
document.querySelectorAll('form[data-d5-confirm]').forEach(form=>{
 const fields=['trip_id','driver_id','vehicle_id','pickup_datetime','ends_at','confirmed_price','confirmed_surcharge'];
 const label=control=>control?.closest('label')?.childNodes[0]?.textContent?.trim()||control?.name;
 const display=control=>control?.tagName==='SELECT'?control.selectedOptions[0]?.textContent:control?.value;
 const original=Object.fromEntries(fields.map(name=>[name,display(form.elements[name])]));let approved=false;
 form.addEventListener('submit',event=>{if(approved)return;event.preventDefault();const submitter=event.submitter;const dialog=document.createElement('dialog');dialog.className='d5-confirm-dialog';const title=document.createElement('h2');title.id='d5-confirm-title';title.textContent='Kiểm tra trước khi xác nhận';dialog.setAttribute('aria-labelledby',title.id);dialog.append(title);const description=document.createElement('p');description.textContent='Server sẽ kiểm tra lại lịch, sức chứa và người nhận khi lưu. Xác nhận đơn không đồng nghĩa Zalo đã gửi thành công.';dialog.append(description);
 const table=document.createElement('table');const head=document.createElement('thead');const tr=document.createElement('tr');for(const text of ['Thông tin','Đang hiển thị','Sau khi lưu']){const th=document.createElement('th');th.textContent=text;tr.append(th);}head.append(tr);table.append(head);const body=document.createElement('tbody');for(const name of fields){const control=form.elements[name];const row=document.createElement('tr');for(const text of [label(control),original[name]||'Chưa chọn',display(control)||'Chưa chọn']){const cell=document.createElement('td');cell.textContent=text;row.append(cell);}body.append(row);}table.append(body);const wrap=document.createElement('div');wrap.className='table-wrap';wrap.append(table);dialog.append(wrap);const actions=document.createElement('div');actions.className='d5-actions';const cancel=document.createElement('button');cancel.type='button';cancel.className='button soft';cancel.textContent='Quay lại chỉnh sửa';const save=document.createElement('button');save.type='button';save.className='button accent';save.textContent=submitter?.textContent||'Xác nhận lưu';actions.append(cancel,save);dialog.append(actions);document.body.append(dialog);cancel.onclick=()=>dialog.close();dialog.addEventListener('close',()=>dialog.remove());save.onclick=()=>{approved=true;dialog.close();form.requestSubmit(submitter);};dialog.showModal();
 });
});
document.addEventListener('click', async event => {
  const copy=event.target.closest('[data-d5-copy]');if(copy){try{await navigator.clipboard.writeText(document.getElementById(copy.dataset.d5Copy).value);d5Feedback('Đã sao chép. Hãy gửi trong Zalo trước khi đánh dấu đã gửi.');}catch{d5Feedback('Không truy cập được clipboard. Chọn nội dung và sao chép thủ công.');}}
  const up=event.target.closest('[data-d5-up]'),down=event.target.closest('[data-d5-down]');if(up){const item=up.closest('li');if(item.previousElementSibling)item.parentNode.insertBefore(item,item.previousElementSibling);}if(down){const item=down.closest('li');if(item.nextElementSibling)item.parentNode.insertBefore(item.nextElementSibling,item);}
  if(event.target.closest('[data-d5-card]')){try{await d5DownloadCard();}catch{d5Feedback('Không tạo được ảnh xác nhận. Bạn vẫn có thể sao chép nội dung và gửi ảnh xe riêng.');}}
});
document.addEventListener('change',async event=>{const input=event.target.closest('[data-d5-upload]');if(!input?.files?.[0])return;const data=new FormData();data.set('op','upload');data.set('visibility','private');data.set('image',input.files[0]);input.disabled=true;try{const result=await mediaRequest(data);const target=document.querySelector(`[name="${CSS.escape(input.dataset.d5Upload)}"]`);target.value='/media/'+result.media.id+'/original';target.dispatchEvent(new Event('change',{bubbles:true}));d5Feedback('Đã upload ảnh riêng tư. Lưu hồ sơ để liên kết ảnh.');}catch(error){d5Feedback(error.message);}finally{input.disabled=false;}});
async function d5DownloadCard(){
 const v=JSON.parse(document.querySelector('#d5-card-data').textContent);await document.fonts.ready;const canvas=document.createElement('canvas');canvas.width=1080;canvas.height=1350;const c=canvas.getContext('2d');c.fillStyle='#f3f5ee';c.fillRect(0,0,1080,1350);c.fillStyle='#123e34';c.fillRect(0,0,1080,300);c.fillStyle='#d9b978';c.font='600 28px sans-serif';c.fillText('HANOIRIDE · TRANSFER DETAILS',64,80);c.fillStyle='#fff';c.font='700 56px sans-serif';c.fillText(v.booking_code,64,165);c.font='400 34px sans-serif';c.fillText(v.pickup_date+' · '+v.pickup_time,64,230);
 let y=350;const line=(label,text)=>{c.fillStyle='#5b6c61';c.font='400 23px sans-serif';c.fillText(label,64,y);y+=38;c.fillStyle='#183d32';c.font='600 30px sans-serif';let row='',lines=0;const words=String(text||'Đang xác nhận').split(' ');for(let i=0;i<words.length;i++){const word=words[i];if(c.measureText(row+word).width>940){c.fillText(row,64,y);y+=38;row='';lines++;if(lines===2){row='… Xem chi tiết trong tin nhắn';break;}}row+=word+' ';}c.fillText(row,64,y);y+=55;};line('ĐIỂM ĐÓN',v.pickup_address);line('ĐIỂM TRẢ',v.dropoff_address);line('TÀI XẾ',v.driver_name+' · '+v.driver_phone);line('PHƯƠNG TIỆN',v.vehicle_brand+' '+v.vehicle_model+' · '+v.vehicle_plate);line('TỔNG TIỀN',v.total_price);
 const drawPhoto=async(source,x,w)=>{if(!source)return;try{const path=new URL(source,location.origin).pathname;if(!/^\/(?:chuyen-di|media)\//.test(path))return;const photo=new Image();photo.src=path;await photo.decode();const scale=Math.min(w/photo.naturalWidth,230/photo.naturalHeight);const width=photo.naturalWidth*scale,height=photo.naturalHeight*scale;c.drawImage(photo,x+(w-width)/2,970+(230-height)/2,width,height);}catch{/* Text remains usable when the private photo has expired. */}};if(y<960){await drawPhoto(v.vehicle_photo_url,64,640);await drawPhoto(v.driver_photo_url,754,260);}c.fillStyle='#123e34';c.fillRect(0,1240,1080,110);c.fillStyle='#fff';c.font='400 28px sans-serif';c.fillText('Hotline '+v.hotline+' · '+v.passenger_count+' hành khách',64,1306);const blob=await new Promise(resolve=>canvas.toBlob(resolve,'image/png'));if(!blob)throw Error('Canvas');const url=URL.createObjectURL(blob);const a=document.createElement('a');a.href=url;a.download='xac-nhan-'+v.booking_code+'.png';a.click();setTimeout(()=>URL.revokeObjectURL(url),10000);d5Feedback('Đã tạo ảnh trên thiết bị. Ảnh không được lưu vào thư mục công khai của website.');
}

// Fetch the current server-side assignment before copying; stale tabs must not copy old driver/customer data.
document.addEventListener('click', async event => {
 const button=event.target.closest('[data-d5-driver-copy]');if(!button)return;
 button.disabled=true;
 try {
  const response=await fetch('/admin/dispatch-api',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':document.querySelector('meta[name=csrf-token]')?.content||''},body:JSON.stringify({op:'d5_driver_preview',booking_id:button.dataset.d5DriverCopy,assignment_version:button.dataset.d5DriverVersion,target_driver_id:button.dataset.d5DriverTarget||'0'})});
  const result=await response.json();if(!response.ok)throw Error(result.error||'Không lấy được thông tin tài xế hiện tại. Tải lại đơn.');
  if(['unknown','sending'].includes(result.previous_status)){d5Feedback('Lệnh API chưa rõ kết quả. Đối soát trên ZaChat trước khi gửi thủ công để tránh trùng.');return;}
  const text=document.getElementById('d5-driver-message');text.value=result.body;
  try{await navigator.clipboard.writeText(result.body);d5Feedback('Đã sao chép thông tin khách'+(result.driver_name?' cho tài xế '+result.driver_name:'')+'. Hãy dán vào đúng hội thoại; website chưa gửi tin.');}
  catch{text.focus();text.select();d5Feedback('Đã chọn nội dung mới nhất. Nhấn Ctrl+C hoặc dùng Sao chép trên điện thoại rồi gửi cho đúng tài xế.');}
 }catch(error){d5Feedback(error.message);}finally{button.disabled=false;}
});

const d5FoldDriver = value => String(value).normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/[đĐ]/g,'d').toLowerCase();
document.querySelectorAll('[data-d5-driver-search]').forEach(input=>{
 const select=input.closest('form')?.elements.namedItem(input.dataset.d5DriverSearch),picker=input.closest('.d5-driver-picker');
 if(!select||!picker)return;const results=picker.querySelector('[data-d5-driver-results]'),status=picker.querySelector('[data-d5-driver-count]');
 const options=Array.from(select.options).filter(o=>o.value&&!o.disabled).map(o=>({value:o.value,label:o.textContent.trim()}));
 const close=()=>{results.hidden=true;results.replaceChildren();};
 const choose=option=>{select.value=option.value;select.dispatchEvent(new Event('change',{bubbles:true}));input.value=option.label;status.textContent='Đã chọn: '+option.label;close();input.focus();};
 input.addEventListener('input',()=>{
  const raw=d5FoldDriver(input.value.trim());close();if(!raw){status.textContent='Gõ để tìm rồi bấm chọn một kết quả bên dưới.';return;}
  const phone=/^\+?\d[\d\s().-]*$/.test(raw);const query=phone?raw.replace(/[\s().-]/g,'').replace(/^\+84/,'0').replace(/^84(?=\d{9}$)/,'0'):raw;
  const words=query.split(/\s+/).filter(Boolean);const matches=options.filter(o=>{const text=phone?o.label.replace(/[\s().-]/g,''):d5FoldDriver(o.label);return words.every(word=>text.includes(word));});
  status.textContent=matches.length?'Có '+matches.length+' tài xế phù hợp. Bấm vào tên để chọn.':'Không có tài xế phù hợp. Thử tên hoặc số khác.';
  if(!matches.length)return;const list=document.createElement('ul');for(const option of matches.slice(0,50)){const item=document.createElement('li'),button=document.createElement('button');button.type='button';button.className='d5-driver-result';button.textContent=option.label;button.dataset.driverValue=option.value;button.addEventListener('click',()=>choose(option));item.append(button);list.append(item);}results.append(list);results.hidden=false;if(matches.length>50)status.textContent+=' Đang hiện50 kết quả đầu; nhập thêm để thu hẹp.';
 });
 input.addEventListener('keydown',event=>{if(event.key==='Enter'){event.preventDefault();results.querySelector('button')?.focus();}else if(event.key==='ArrowDown'){event.preventDefault();results.querySelector('button')?.focus();}else if(event.key==='Escape'){event.preventDefault();close();}});
 results.addEventListener('keydown',event=>{const buttons=Array.from(results.querySelectorAll('button')),index=buttons.indexOf(document.activeElement);if(event.key==='ArrowDown'||event.key==='ArrowUp'){event.preventDefault();const next=event.key==='ArrowDown'?Math.min(index+1,buttons.length-1):Math.max(index-1,0);buttons[next]?.focus();}else if(event.key==='Escape'){event.preventDefault();close();input.focus();}});
 select.addEventListener('change',()=>{close();status.textContent=select.value?'Đã chọn: '+select.selectedOptions[0].textContent:'Chưa chọn tài xế.';if(select.name==='driver_receiver_id')select.form.requestSubmit();});
});
document.querySelectorAll('form[data-d5-confirm]').forEach(form=>{
 const driver=form.elements.namedItem('driver_id'),vehicle=form.elements.namedItem('vehicle_id'),data=form.querySelector('[data-d5-driver-defaults]'),fleetData=form.querySelector('[data-d5-driver-vehicles]');if(!driver||!vehicle||!data||!fleetData)return;let defaults,fleet;try{defaults=JSON.parse(data.textContent);fleet=JSON.parse(fleetData.textContent);}catch{return;}
 const render=changed=>{const previous=vehicle.value,ids=fleet.drivers[driver.value]||[];vehicle.replaceChildren();const empty=document.createElement('option');empty.value='';empty.textContent=!driver.value?'Chọn tài xế trước':ids.length?'Chọn xe của tài xế':'Tài xế chưa có xe liên kết';vehicle.append(empty);
 for(const id of ids){const record=fleet.vehicles[id];if(!record)continue;const option=document.createElement('option');option.value=String(id);option.textContent=record.label;vehicle.append(option);}
 const preferred=String(defaults[driver.value]||'');vehicle.value=changed?(ids.includes(preferred)?preferred:(ids.length===1?String(ids[0]):'')):(ids.includes(previous)?previous:'');
 const status=form.querySelector('[data-d5-vehicle-status]');if(status)status.textContent=!driver.value?'Chọn tài xế để xem phương tiện của người đó.':ids.length?'Có '+ids.length+' phương tiện của tài xế này.':'Tài xế chưa có xe liên kết. Cập nhật Tài xế mặc định trong hồ sơ Phương tiện vận hành.';
 if(changed){vehicle.dispatchEvent(new Event('change',{bubbles:true}));d5Feedback(ids.length?'Đã lọc xe của tài xế. Kiểm tra phương tiện và lịch trước khi lưu.':'Tài xế chưa có xe liên kết; hãy cập nhật hồ sơ phương tiện trước.');}
 };
 render(false);driver.addEventListener('change',()=>render(true));
});
