import os

# Database configuration
# Example using MySQL — adjust to your DB engine and credentials
SQLALCHEMY_DATABASE_URI = os.getenv(
    "DATABASE_URL",
    "mysql+pymysql://root:password@localhost/expensetrack"
)

SQLALCHEMY_TRACK_MODIFICATIONS = False

# JWT configuration
JWT_SECRET_KEY = os.getenv("JWT_SECRET_KEY", "supersecretkey")  # Change this in production!

# Application settings
DEBUG = True
