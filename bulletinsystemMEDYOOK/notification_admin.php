Can't create, edit, or upload … If your storage is full for 2+ years, your files may be deleted from Drive and Gmail.
from flask import Flask, session, jsonify
import mysql.connector
from datetime import datetime, timedelta

app = Flask(_name_)
app.secret_key = 'your_secret_key'  # Replace with a secure secret

def get_db_connection():
    return mysql.connector.connect(
        host='localhost',
        user='your_user',
        password='your_password',
        database='your_database'
    )

@app.route('/admin/notifications', methods=['GET'])
def admin_notifications():
    # Check if user is logged in and is an admin
    if 'user_id' not in session or session.get('role') != 'admin':
        return jsonify({'success': False, 'error': 'Unauthorized'}), 403

    try:
        db = get_db_connection()
        cursor = db.cursor(dictionary=True)

        last_7_days = datetime.now() - timedelta(days=7)

        query = """
        SELECT bulletin_id, title, department_id, status, created_at, expiration_date
        FROM bulletins_tbl
        WHERE created_at >= %s OR (status = 'archived' AND expiration_date >= %s)
        ORDER BY created_at DESC
        """
        cursor.execute(query, (last_7_days, last_7_days))
        notifications = cursor.fetchall()

        return jsonify({'success': True, 'notifications': notifications})

    except Exception as e:
        return jsonify({'success': False, 'error': str(e)})
    finally:
        cursor.close()
        db.close()

<button id="adminNotifBtn">
    Admin Notifications: <span id="adminNotifCount" style="color:red;"></span>
</button>

<script>
fetch('/admin/notifications')
  .then(response => response.json())
  .then(data => {
    if (data.success && data.notifications.length > 0) {
        document.getElementById('adminNotifCount').innerText = data.notifications.length;
    }
  });
</script>