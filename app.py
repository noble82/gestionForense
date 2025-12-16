from flask import Flask, session, redirect, url_for
from models import db
from auth import auth_bp

app = Flask(__name__)

# Configuration
app.config['SECRET_KEY'] = 'your-secret-key-change-this-in-production'
app.config['SQLALCHEMY_DATABASE_URI'] = 'sqlite:///users.db'
app.config['SQLALCHEMY_TRACK_MODIFICATIONS'] = False

# Initialize extensions
db.init_app(app)

# Register blueprints
app.register_blueprint(auth_bp, url_prefix='/auth')

@app.route('/')
def index():
    return "Flask Application with Authentication Module"

@app.route('/dashboard')
def dashboard():
    # Simple dashboard route that requires authentication
    if 'user_id' not in session:
        return redirect(url_for('auth.login'))
    return f"Welcome to your dashboard, {session['username']}!"

if __name__ == '__main__':
    with app.app_context():
        db.create_all()  # Create tables
    app.run(debug=True)