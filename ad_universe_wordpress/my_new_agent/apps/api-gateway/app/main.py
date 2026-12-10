from fastapi import FastAPI
from pydantic import BaseModel
from datetime import datetime, timezone

app = FastAPI(
    title="TITAN Control Plane API",
    version="1.0.0",
    description="V1 starter API. Authentication and business routes are not yet implemented."
)

class HealthResponse(BaseModel):
    status: str
    timestamp: datetime

@app.get("/health/live", response_model=HealthResponse, tags=["health"])
async def live():
    return HealthResponse(status="ok", timestamp=datetime.now(timezone.utc))

@app.get("/health/ready", response_model=HealthResponse, tags=["health"])
async def ready():
    # Replace with dependency checks for MySQL, Redis and Temporal before production.
    return HealthResponse(status="ready", timestamp=datetime.now(timezone.utc))
