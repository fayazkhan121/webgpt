# Web GPT

A web application for chatting with ChatGPT. Users can register, login, and chat with OpenAI's API.

## Benefits

- **Your own ChatGPT interface** - Run it on your own server, full control
- **Save all conversations** - All chat history is stored in your database
- **Multiple users** - Each user has their own account and chat history
- **Secure** - Your API keys are encrypted, passwords are hashed
- **Private** - Everything runs on your server, no third-party tracking
- **Free to use** - Only pay for OpenAI API usage, the app itself is free
- **Works offline** - Once set up, works without internet (except for API calls)
- **Customizable** - You can modify the code to fit your needs

## What You Need

- Docker Desktop installed
- An OpenAI API key (get it from https://platform.openai.com/api-keys)

## How to Run

### Step 1: Start Docker

Make sure Docker Desktop is running on your computer.

### Step 2: Run the Application

**Windows:**
```
RUN_DOCKER.bat
```

**Mac/Linux:**
```
chmod +x RUN_DOCKER.sh
./RUN_DOCKER.sh
```

**Or use command line:**
```
docker-compose up -d
```

Wait about 30 seconds for everything to start.

### Step 3: Open in Browser

Go to: http://localhost:8080

### Step 4: Create Account

1. Click "Sign up"
2. Enter username, email, and password
3. Password must be at least 8 characters with uppercase, lowercase, and numbers
4. Click "Create Account"

### Step 5: Add Your API Key

1. Login with your account
2. Click Settings (gear icon)
3. Enter your OpenAI API key
4. Click "Save API Key"

### Step 6: Start Chatting

Type a message and press Enter or click Send.

## Database Access

If you need to access the database:

- phpMyAdmin: http://localhost:8081
- Username: root
- Password: root_password
- Database: chatgpt_webapp

## Stop the Application

```
docker-compose down
```

## Common Commands

```
# View logs
docker-compose logs -f

# Restart
docker-compose restart

# Stop everything
docker-compose down
```

## Troubleshooting

**Can't access the website?**
- Make sure Docker is running
- Wait 30 seconds after starting
- Check if port 8080 is already in use

**Can't login?**
- Make sure you registered an account first
- Check password requirements
- Account locks after 5 wrong attempts (wait 15 minutes)

**Database error?**
- Wait longer for database to start
- Check logs: docker-compose logs db

## Files

- `config/database.php` - Database settings
- `config/config.php` - Application settings
- `database/schema.sql` - Database structure
- `docker-compose.yml` - Docker configuration

## Notes

- All chat history is saved in the database
- Your API key is encrypted before storing
- Sessions stay active for 1 hour
- Change default passwords before using in production
