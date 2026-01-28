# Deployment Guide - School Management System

## Hosting on Railway.app (Recommended)

### Prerequisites
- GitHub account with your code pushed
- Railway.app account (free signup)
- MySQL database

---

## **Step-by-Step Deployment**

### **1. Create Railway Account**
1. Go to [railway.app](https://railway.app)
2. Click "Sign in with GitHub"
3. Authorize Railway to access your GitHub account

### **2. Create a New Project**
1. Click **"New Project"** button
2. Select **"Deploy from GitHub repo"**
3. Find and select **`school_system`** repository
4. Click **"Deploy now"**

### **3. Add MySQL Database**
1. In your Railway dashboard, click **"+ Add Service"**
2. Select **"MySQL"**
3. A new MySQL service will be created
4. Railway automatically sets environment variables:
   - `DATABASE_URL` (automatically configured)
   - Or manually: `DB_HOST`, `DB_USER`, `DB_PASSWORD`, `DB_NAME`

### **4. Import Database Schema**
1. In Railway, open your MySQL service
2. Find the **"Connect"** tab
3. Use **phpMyAdmin link** OR connect via MySQL client
4. Import the `database/school_system.sql` file

**Or use command line:**
```bash
mysql -h <host> -u <user> -p <database> < database/school_system.sql
```

### **5. Configure Environment Variables**
In Railway dashboard, go to your **Web Service → Variables** and add:

```
DB_HOST=<your-mysql-host>
DB_USER=<your-mysql-user>
DB_PASS=<your-mysql-password>
DB_NAME=school_system
DB_PORT=3306
```

Railway automatically provides these from MySQL service, but you can override if needed.

### **6. Deploy**
1. Railway auto-deploys on every Git push
2. Check deployment status in the **"Deployments"** tab
3. Once successful, your app URL appears at the top

### **7. Access Your Application**
- Your app will be available at: `https://your-app-name.railway.app`
- Login with default credentials:
  - **Username**: `admin`
  - **Password**: `admin123`

---

## **Important Notes**

⚠️ **Change Default Password**: Log in and change the admin password immediately!

⚠️ **HTTPS Only**: Railway provides HTTPS by default - no extra setup needed

✅ **Auto-Deploy**: Every time you push to GitHub, Railway automatically redeploys

✅ **Logs**: View real-time logs in Railway dashboard to debug issues

---

## **Troubleshooting**

### Deployment fails
- Check the **Logs** tab in Railway
- Ensure `database/school_system.sql` is in your repo
- Verify environment variables are set correctly

### Database connection error
- Verify MySQL service is running (check Railway dashboard)
- Confirm database credentials in environment variables
- Check if database schema was imported successfully

### Pages show 404
- Ensure `index.php` is in the root directory
- Check Railway's **"Deploy from"** setting

---

## **Alternative Hosting Options**

### Render.com
1. Go to [render.com](https://render.com)
2. Connect GitHub and create Web Service
3. Add MySQL database from Render dashboard
4. Set environment variables same as above

### Heroku
1. Install [Heroku CLI](https://devcenter.heroku.com/articles/heroku-cli)
2. Run: `heroku login` and `heroku create your-app-name`
3. Add MySQL addon: `heroku addons:create cleardb:ignite`
4. Push: `git push heroku main`

---

## **Local Development**

To run locally with XAMPP:
1. Start XAMPP (Apache + MySQL)
2. Place project in `C:\xampp\htdocs\school_system\`
3. Import database at `http://localhost/phpmyadmin`
4. Access at `http://localhost/school_system/`

---

**Questions?** Check Railway documentation: [docs.railway.app](https://docs.railway.app)
