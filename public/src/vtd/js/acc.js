/* Module Shop Acc - JS dùng chung. Toast dùng notyf() của WusTeam. */
(function(){
  var AJAX='/ajax/acc/global';
  function toast(msg,type){ if(typeof notyf==='function') notyf(msg,type||'success',4000); else alert(msg); }
  window.AccUI={toast:toast,
    post:function(action,data,cb,btn){
      var fd=(data instanceof FormData)?data:(function(o){var f=new FormData();for(var k in o)f.append(k,o[k]);return f;})(data||{});
      fd.append('action',action);
      if(btn)$(btn).attr('disabled',true);
      $.ajax({url:AJAX,method:'POST',data:fd,processData:false,contentType:false,dataType:'json'})
       .done(function(r){toast(r.message,r.status?'success':'danger');cb&&cb(r);})
       .fail(function(){toast('Lỗi kết nối máy chủ.','danger');})
       .always(function(){if(btn)$(btn).attr('disabled',false);});
    }};
  $(document).on('submit','form[data-acc-action]',function(e){
    e.preventDefault(); var f=$(this), btn=f.find('[type=submit]');
    var next=f.data('acc-next');
    AccUI.post(f.data('acc-action'),new FormData(this),function(r){
      if(r.status){ if(r.redirect) setTimeout(function(){location.href=r.redirect},700); else if(next==='reload') setTimeout(function(){location.reload()},700); }
    },btn);
  });
  $(document).on('click','[data-acc-do]',function(e){
    e.preventDefault(); var b=$(this);
    if(b.data('confirm') && !confirm(b.data('confirm'))) return;
    var d={}; $.each(this.attributes,function(){ if(this.name.indexOf('data-p-')===0) d[this.name.substr(7)]=this.value; });
    AccUI.post(b.data('acc-do'),d,function(r){ if(r.status){ if(r.redirect) setTimeout(function(){location.href=r.redirect},700); else setTimeout(function(){location.reload()},700);} },b);
  });
  $(document).on('click','.acc-copy',function(){
    var t=$(this).data('copy'); if(navigator.clipboard) navigator.clipboard.writeText(String(t)); toast('Đã sao chép!');
  });
  $(document).on('input','.acc-money',function(){ var v=this.value.replace(/\D/g,''); this.value=v?Number(v).toLocaleString('vi-VN'):''; });
  $(document).on('change','.acc-files',function(){
    var box=$($(this).data('preview')).empty();
    Array.prototype.slice.call(this.files,0,8).forEach(function(f){var r=new FileReader();r.onload=function(e){box.append('<img src="'+e.target.result+'">')};r.readAsDataURL(f);});
  });
})();
