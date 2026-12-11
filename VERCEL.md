# النشر على Vercel (للتجربة)

1. ارفع مجلد المشروع على GitHub (أو استخدم `npx vercel` من الكمبيوتر).
2. على vercel.com: Add New > Project > اختار الريبو > Deploy.
3. من Settings > Environment Variables ضيف:
   - SECRET_KEY = أي نص عشوائي طويل
   - ADMIN_PASSWORD = باسورد الإدارة (12 حرف على الأقل)
4. اعمل Redeploy.

تنبيه: Vercel بيشغّل الموقع كـ serverless وقاعدة SQLite بتتحط في /tmp،
يعني الطلبات والسلة بتتمسح كل شوية. ده مناسب للتجربة والعرض فقط.
للتشغيل الحقيقي استخدم Dockerfile على Railway / Render / Fly.io مع volume للداتا.
