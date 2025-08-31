# Finance Transaction Processing Microservice

## Core Design Decisions & Rationale

### 1. Architecture Patterns & Design Principles

#### **Single Responsibility Actions**
- **Choice**: Split monolithic controller into focused action classes
- **Why**:
  - Each action has one clear purpose (create vs. aggregate)
  - Easier to test, maintain, and extend individual functionality
  - Follows SOLID principles for better code organization

#### **DTO + Application Model Pattern**
- **Choice**: Separate request DTOs from internal application models
- **Why**:
  - **Separation of Concerns**: API contracts separate from business logic
  - **Validation Isolation**: Input validation happens at API boundary
  - **Type Safety**: Strong typing prevents runtime errors
  - **Flexibility**: Internal models can evolve independently of API contracts

#### **Factory Pattern for Entities**
- **Choice**: Private constructors with static `create()` methods
- **Why**:
  - **Immutability**: Prevents direct instantiation and modification
  - **Validation**: Centralized creation logic ensures valid state
  - **UUID Generation**: Automatic UUID v7 generation during creation

### 2. Data Design & Storage Decisions

#### **Compound Index Strategy**
- **Choice**: Single compound index on `(recordId, sourceId)`
- **Why**:
  - **Idempotency**: Ensures unique processing per source
  - **Performance**: Optimizes duplicate detection queries
  - **Scalability**: Supports multiple sources with same record IDs
  - **Storage Efficiency**: Single index reduces storage overhead

#### **UUID v7 for Primary Keys**
- **Choice**: Time-ordered UUIDs instead of auto-increment
- **Why**:
  - **Distributed Systems**: No coordination needed for ID generation
  - **Time Ordering**: Natural chronological sorting without additional indexes
  - **Security**: Non-sequential IDs prevent enumeration attacks
  - **Scalability**: Multiple instances can generate IDs independently

### 3. Business Logic Design Decisions

#### **Early Alert Threshold Check**
- **Choice**: Check threshold before any database operations
- **Why**:
  - **Performance**: Prevents unnecessary database queries for high-value transactions
  - **Resource Efficiency**: Saves database connections and processing time
  - **Immediate Response**: Alerts are triggered instantly without delay
  - **Cleaner Flow**: Early return simplifies the processing logic

#### **Idempotency Implementation**
- **Choice**: Check for existing records before processing
- **Why**:
  - **Reliability**: Prevents duplicate processing in distributed systems
  - **Data Integrity**: Ensures consistent state across retries
  - **Performance**: Avoids unnecessary processing of duplicate messages
  - **Audit Trail**: Maintains clear record of what was processed

#### **Race Condition Prevention**
- **Choice**: Database row locking with transaction management
- **Why**:
  - **Concurrency Safety**: Prevents race conditions in high-throughput scenarios
  - **Atomicity**: Ensures lock acquisition and record creation happen atomically
  - **Database-Level Protection**: Uses `SELECT ... FOR UPDATE` for reliable locking
  - **Rollback Safety**: Automatic rollback on errors maintains data consistency

#### **Message Reliability with Outbox Pattern**
- **Choice**: Store messages in database outbox table within same transaction
- **Why**:
  - **Reliability**: Messages are only sent after successful record creation
  - **Consistency**: Prevents message loss if database transaction fails
  - **Atomicity**: Message storage and record creation succeed or fail together
  - **Recovery**: Failed messages can be retried from the outbox table
  - **Audit Trail**: Complete record of all messages sent for debugging

### 4. API Design Decisions

#### **Automatic Request Deserialization**
- **Choice**: Use `#[MapRequestPayload]` attribute
- **Why**:
  - **Developer Experience**: Reduces boilerplate code
  - **Error Handling**: Better validation error messages
  - **Type Safety**: Automatic conversion from JSON to typed objects
  - **Symfony Integration**: Leverages framework's built-in capabilities

#### **Comprehensive Validation**
- **Choice**: Multiple validation layers (DTO + Service)
- **Why**:
  - **Security**: Prevents invalid data from reaching business logic
  - **Data Quality**: Ensures consistent data format
  - **Error Reporting**: Clear feedback on validation failures
  - **Maintainability**: Centralized validation rules

#### **HTTP Status Code Strategy**
- **Choice**: 201 for success, 202 for processed with conditions, 400 for validation errors
- **Why**:
  - **REST Compliance**: Follows HTTP specification standards
  - **Client Handling**: Clear distinction between different response types
  - **User Experience**: Clear feedback on request outcomes

## Assumptions & Trade-offs

### **Performance Assumptions**
- **Throughput**: 100,000 messages/hour is achievable with current architecture
- **Latency**: Database queries will complete within acceptable timeframes
- **Memory**: Aggregation results will fit in available memory

## Future Considerations & Evolution

### **Planned Enhancements**
- **Message Queues**: Replace logging with proper message bus for production
- **Caching**: Add Redis for frequently accessed aggregation results

### **Current vs. Future Message Handling**

#### **Current Implementation (Development/Testing)**
- **Approach**: Direct logging of messages for development purposes
- **Benefits**: Simple, immediate feedback, no external dependencies
- **Limitations**: No message delivery guarantees, no retry mechanism
- **Use Case**: Development, testing, and proof-of-concept scenarios

#### **Future Implementation (Production)**
- **Approach**: Outbox pattern with background message processing
- **Benefits**: 
  - **Reliability**: Messages are only sent after successful database operations
  - **Consistency**: Database and message state are always in sync
  - **Recovery**: Failed message deliveries can be retried
  - **Monitoring**: Complete visibility into message processing status
- **Use Case**: Production environments with high reliability requirements

### **Technical Implementation Example**
```php
// Current implementation (logging only)
$this->logger->info('Notification message emitted', $message);

// Future implementation with outbox pattern
$outboxMessage = new MessageOutbox(
    'notification',
    json_encode($message),
    'pending',
    new \DateTimeImmutable()
);
$this->entityManager->persist($outboxMessage);

// Message is stored in same transaction as record creation
// Background worker processes outbox messages after transaction commit
// If transaction fails, message is automatically rolled back
```
