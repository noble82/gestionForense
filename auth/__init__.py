"""
Authentication Blueprint for Flask Application
"""
from flask import Blueprint

auth_bp = Blueprint('auth', __name__)

from . import routes