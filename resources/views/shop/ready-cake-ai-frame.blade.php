<!doctype html>
<html lang="ar"><meta charset="utf-8">
<meta name="joma-ready-ai" content="v4" data-revision="13.1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<script>
(() => {
  'use strict';
  const storefront = 'https://jomacake.com';
  const send = data => window.parent.postMessage({ protocol: 'joma-ready-ai-v2', ...data }, storefront);
  const csrf = document.querySelector('meta[name="csrf-token"]').content;

  async function poll(path) {
    const deadline = Date.now() + 345000;
    const missingAfter = Date.now() + 24000;
    while (Date.now() < deadline) {
      await new Promise(resolve => setTimeout(resolve, 4000));
      try {
        const response = await fetch(path, { headers: { Accept: 'application/json' }, cache: 'no-store' });
        const data = await response.json();
        if (data.status === 'done' || data.status === 'failed') return data;
        if (data.status === 'missing' && Date.now() > missingAfter) break;
      } catch (_) {
        // Gateway interruptions are recovered through the same session's job endpoint.
      }
    }
    return { message: 'تعذّر الحصول على المعاينة. جرّب مرة أخرى.' };
  }

  // المحادثة (صفحة المنتج الجديدة): رد الذكاء، وصفحة جوماكيك تقرر تولّد أو تعدّل الصورة
  async function chat(message) {
    const { token, id, size, layers, previewShape, messages, stage, writingState, writing } = message;
    if (typeof token !== 'string' || !/^[a-f\d-]{36}$/i.test(token)) return;
    const out = data => send({ type: 'chat-result', token, ...data });
    if (!Number.isSafeInteger(id) || id < 1 || !Number.isSafeInteger(size) || size < 1
        || !Number.isInteger(layers) || layers < 1 || layers > 4 || !Array.isArray(messages) || !messages.length
        || (previewShape && !['round','heart','cone','sunset','star','dome'].includes(previewShape))) {
      out({ message: 'تعذّر التحقق من خيارات المحادثة (AI_INPUT). اختاري المقاس والطبقات مرة ثانية.' });
      return;
    }
    const form = new FormData();
    form.set('shape', 'original');
    form.set('size', String(size));
    form.set('layers', String(layers));
    if (previewShape) form.set('preview_shape', previewShape);
    if (stage === 'first') form.set('stage', 'first');
    if (['unknown', 'none', 'same', 'text'].includes(writingState)) form.set('writing_state', writingState);
    if (typeof writing === 'string' && writing.trim()) form.set('writing', writing.trim().slice(0, 120));
    let n = 0;
    for (const m of messages.slice(-40)) {
      if (!m || !['user', 'assistant'].includes(m.role) || typeof m.content !== 'string' || !m.content.trim()) continue;
      form.set('messages[' + n + '][role]', m.role);
      form.set('messages[' + n + '][content]', m.content.trim().slice(0, 500));
      n++;
    }
    try {
      const response = await fetch('/products/' + id + '/ai/chat', {method: 'POST', body: form, headers: {'Accept': 'application/json', 'X-CSRF-TOKEN': csrf}});
      if (response.status === 419) {
        out({ message: 'انتهت الجلسة. أعيدي إرسال رسالتك.' });
        location.reload();
        return;
      }
      const data = await response.json().catch(() => null);
      if (!response.ok || typeof data?.reply !== 'string') {
        const msg = Object.values(data?.errors || {})[0]?.[0] || data?.message;
        out({ message: typeof msg === 'string' ? msg.slice(0, 300) : 'تعذّر الرد الحين (AI_CHAT_' + response.status + '). جربي مرة ثانية.' });
        return;
      }
      out({ reply: data.reply.slice(0, 600), action: data.action, note: (data.plan || data.note || '').slice(0, 400), instruction: data.instruction || '',
        writing_status: data.writing_status || '', writing: data.writing || '' });
    } catch (_) {
      out({ message: 'تعذّر الاتصال بالذكاء (AI_CHAT). جربي مرة ثانية.' });
    }
  }

  let busy = false;
  window.addEventListener('message', async event => {
    if (event.origin !== storefront || event.source !== window.parent) return;
    const message = event.data;
    if(message?.protocol !== 'joma-ready-ai-v2')return;
    if(message.type==='ping'){send({type:'ready'});return;}
    if(message.type==='chat'){await chat(message);return;}
    if(message.type!=='edit')return;
    const { token, id, size, layers, note, writing, previewShape, previousImage, previous, files } = message;
    if(typeof token!=='string'||! /^[a-f\d-]{36}$/i.test(token))return;
    const fail=message=>send({type:'result',token,message});
    if(busy){fail('يوجد تعديل قيد المعالجة (AI_BUSY).');return;}
    if (!Number.isSafeInteger(id) || id < 1
        || !Number.isSafeInteger(size) || size < 1 || !Number.isInteger(layers) || layers < 1 || layers > 4
        || typeof note !== 'string' || note.length > 500
        || (typeof writing === 'string' && [...writing.trim()].length > 120)
        || (previewShape && !['round','heart','cone','sunset','star','dome'].includes(previewShape))) {fail('تعذّر التحقق من خيارات المعاينة (AI_INPUT). اختر المقاس والطبقات مجدداً.');return;}
    const validFiles = (Array.isArray(files) ? files.slice(0, 6) : []).filter(file =>
      file instanceof File && /^(image\/jpeg|image\/png|image\/webp)$/.test(file.type) && file.size <= 10485760);
    const inscription = typeof writing === 'string' ? writing.trim() : '';
    if (!note.trim() && !inscription && !previewShape && !validFiles.length) {fail('أدخل التعديل أو صورة مرجعية صالحة (AI_EMPTY).');return;}
    busy = true;
    try {
      const editing = typeof previousImage === 'string' && new RegExp('^[A-Za-z0-9-]+-product-' + id + '\\.png$').test(previousImage);
      const form = new FormData();
      form.set('shape', 'original');
      form.set('size', String(size));
      form.set('layers', String(layers));
      form.set('job', token);
      const instruction = note.trim() || (validFiles.length ? 'Use the attached photos for decoration details only.' : '');
      if (instruction || editing) form.set(editing ? 'instruction' : 'note', instruction || 'Update only the requested inscription or preview shape.');
      if (inscription) form.set('writing', inscription);
      if (previewShape) form.set('preview_shape', previewShape);
      form.set('ready_order_image', '1');
      if (editing) {
        form.set('image', previousImage);
        for (const instruction of (Array.isArray(previous) ? previous.slice(-12) : [])) {
          if (typeof instruction === 'string') form.append('previous[]', instruction.slice(0, 500));
        }
      }
      for (const file of validFiles) form.append('references[]', file, file.name);
      const endpoint = '/products/' + id + '/ai' + (editing ? '/edit' : '');
      let result;
      try {
        const response = await fetch(endpoint, {method: 'POST', body: form, headers: {'Accept': 'application/json', 'X-CSRF-TOKEN': csrf}});
        if (response.status === 419) {
          send({type: 'result', token, message: 'انتهت جلسة تعديل الصورة. افتح الخطوة من جديد ثم أعد المحاولة.'});
          location.reload();
          return;
        }
        if (response.status >= 500) throw new Error('gateway');
        if(response.status===429){fail('بلغت الحد المؤقت لطلبات التوليد (AI_HTTP_429). حاول لاحقاً.');return;}
        const bodyType=response.headers.get('content-type')||'';
        if(!bodyType.includes('json')){fail('استجابة غير متوقعة من خدمة التوليد (AI_HTTP_'+response.status+').');return;}
        result = await response.json();
        if(!response.ok){const msg=Object.values(result?.errors||{})[0]?.[0]||result?.message;fail('تعذّر تنفيذ التعديل (AI_HTTP_'+response.status+'). '+(typeof msg==='string'&&response.status===422?msg.slice(0,300):''));return;}
      } catch (_) {
        result = await poll('/products/ai/' + token);
      }
      const messageText = Object.values(result?.errors || {})[0]?.[0] || result?.message;
      if(!result?.image){fail(typeof messageText==='string'?'لم تكتمل المعاينة (AI_GENERATION): '+messageText.slice(0,300):'لم تكتمل المعاينة (AI_GENERATION).');return;}
      if(!result?.order_image){fail('تم التوليد لكن تعذّر حفظ الصورة للطلب (AI_STORAGE).');return;}
      send({ type: 'result', token, image: result.image, orderImage: result.order_image });
    } catch (_) {
      send({type: 'result', token, message: 'تعذّر إكمال المعاينة. جرّب مرة أخرى.'});
    } finally {
      busy = false;
    }
  });
  send({type: 'ready'});
})();
</script>
