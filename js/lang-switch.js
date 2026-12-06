
(function(){
  function getLang(){
    const u=new URL(window.location.href); return (u.searchParams.get('lang')||localStorage.getItem('csb_lang')||'en').toLowerCase();
  }
  function setLang(lang){ localStorage.setItem('csb_lang',lang); }
  var lang=getLang(); setLang(lang);
  if(lang==='ar'){ document.documentElement.setAttribute('lang','ar'); document.documentElement.setAttribute('dir','rtl'); document.body.classList.add('lang-ar'); }
  var map = {"Home": "الرئيسية", "Ban List": "قائمة الحظر", "Servers": "الخوادم", "Admins": "المشرفون", "Admin Center": "مركز الإدارة", "Website": "الموقع", "Web Admins": "مشرفو الويب", "Web Levels": "مستويات الويب", "Links": "الروابط", "Logs": "السجلات", "Tariffs": "الباقات", "Settings": "الإعدادات", "System Information": "معلومات النظام", "Add Ban": "إضافة حظر", "Add Online Ban": "إضافة حظر مباشر", "Server": "الخادم", "Ban Reasons": "أسباب الحظر", "Assign Admins": "تعيين المشرفين", "Login": "تسجيل الدخول", "Logout": "تسجيل الخروج", "Password": "كلمة المرور", "Loading": "جاري التحميل", "Name": "الاسم", "Address": "العنوان", "Version": "الإصدار", "Nickname": "الاسم المستعار", "Type": "النوع", "Reason": "السبب", "Ban Length": "مدة الحظر", "Ban Date": "تاريخ الحظر", "Search": "بحث", "Save": "حفظ", "Reset": "إعادة تعيين", "Close": "إغلاق", "System Settings": "إعدادات النظام", "System": "النظام", "Appearance": "المظهر", "Comments": "التعليقات", "Files": "الملفات", "Database Size": "حجم قاعدة البيانات", "Total Bans": "إجمالي مرات الحظر", "Active Bans": "عمليات الحظر النشطة", "Clear Cache": "مسح الكاش", "Optimize Database": "تحسين قاعدة البيانات", "Clear Ban List": "تفريغ قائمة الحظر", "Statistics": "الإحصائيات", "Actions": "الإجراءات", "Server Settings": "إعدادات الخادم", "PHP Modules": "وحدات PHP", "Ban Reason Management": "إدارة أسباب الحظر", "Reason Groups": "مجموعات الأسباب", "Reasons": "الأسباب", "Click a group to edit": "انقر على مجموعة للتعديل", "On": "تشغيل", "Off": "إيقاف", "Forever": "دائم", "Never": "أبدًا", "No Players": "لا يوجد لاعبون", "Map": "الخريطة", "Players": "اللاعبون", "Date": "التاريخ", "Time": "الوقت", "User": "المستخدم", "Level": "المستوى", "Info": "معلومات", "Error": "خطأ", "Attention!": "تنبيه!", "Your IP": "عنوان IP الخاص بك", "is banned": "محظور", "is not banned": "غير محظور", "IP Address": "عنوان IP", "Date/Time": "التاريخ/الوقت", "Kick Count": "عدد الطرد", "Show Details": "عرض التفاصيل", "Ban Details": "تفاصيل الحظر", "Your nickname:": "اسمك المستعار:", "Your SteamID:": "SteamID الخاص بك:", "Expires:": "ينتهي:", "Reason:": "السبب:", "Banned by admin:": "تم الحظر بواسطة المشرف:", "Banned on server:": "تم الحظر على الخادم:", "Select": "اختيار", "Select Admins": "اختر المشرفين", "Manage Admins": "إدارة المشرفين", "Manage Servers": "إدارة الخوادم", "Manage Links": "إدارة الروابط", "Database": "قاعدة البيانات", "Host": "المضيف", "Days": "أيام", "Mod": "مود", "Title": "العنوان", "License Agreement": "اتفاقية الترخيص", "I accept the terms": "أوافق على الشروط", "Open": "فتح"};
  function walk(node){
    if(node.nodeType===3){
      var t=node.nodeValue; var s=t.trim(); if(map[s]) node.nodeValue=t.replace(s,map[s]);
    } else if(node.nodeType===1){
      ['placeholder','title','value'].forEach(function(a){ if(node.hasAttribute && node.hasAttribute(a)){ var v=node.getAttribute(a); if(map[v]) node.setAttribute(a,map[v]); }});
      for(var i=0;i<node.childNodes.length;i++) walk(node.childNodes[i]);
    }
  }
  document.addEventListener('DOMContentLoaded', function(){ if(lang==='ar'){ walk(document.body);} });
})();
