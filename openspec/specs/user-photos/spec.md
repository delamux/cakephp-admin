# user-photos Specification

## Purpose

Lets a signed-in user, or an administrator acting on their behalf, give an account a profile photo that is stored privately, served only to signed-in users, and kept consistent with the user record.

## Requirements

### Requirement: Uploaded photos are validated by content
The system SHALL accept a photo only when its content is a JPEG, PNG or WebP image of at most 2 MB and within the maximum pixel dimensions, whatever the client file name or declared type says.

#### Scenario: Non-image disguised as JPEG
- **WHEN** a user uploads a PHP script named `shell.jpg` with type `image/jpeg`
- **THEN** the system shows "The photo must be a JPEG, PNG or WebP image." and stores nothing

#### Scenario: Unsupported image format
- **WHEN** a user uploads a GIF image
- **THEN** the system shows "The photo must be a JPEG, PNG or WebP image." and stores nothing

#### Scenario: File over 2 MB
- **WHEN** a user uploads a file larger than 2 MB
- **THEN** the system shows "The photo cannot be larger than 2 MB." and the user's photo stays empty

#### Scenario: No file chosen
- **WHEN** a user submits the photo form without a file
- **THEN** the system shows "Choose a photo first." and changes nothing

#### Scenario: Image that cannot be decoded
- **WHEN** a user uploads a PNG whose header is valid but whose image data is truncated
- **THEN** the system shows "The photo must be a JPEG, PNG or WebP image." and stores nothing

### Requirement: Photos are stored privately as square WebP under a generated name
The system SHALL re-encode every accepted photo as a 256 × 256 centre-cropped WebP. It SHALL store it outside the public web root at `users/<user id>/photo/<random uuid>.webp` and never use the client's file name.

#### Scenario: Own photo uploaded
- **WHEN** a signed-in user uploads a valid PNG of 300 × 900 pixels
- **THEN** the user's photo is a file named `<uuid>.webp` in `users/<id>/photo/`, outside the web root, of type `image/webp` and 256 × 256 pixels
- **AND** a "photo changed" entry is added to the user's account activity

### Requirement: Replacing a photo removes the previous file
The system SHALL delete the previous photo file once the new photo is saved, and SHALL keep the previous file when the new photo cannot be saved.

#### Scenario: Photo replaced
- **WHEN** a user with a photo uploads a new valid photo
- **THEN** the user record points to the new file, the new file exists and the previous file no longer exists

#### Scenario: Saving the user fails after the file was stored
- **WHEN** a valid photo is stored but saving the user record fails
- **THEN** the system shows "The photo could not be saved. Try again.", deletes the newly stored file, and keeps both the previous photo file and the user record unchanged

#### Scenario: Saving the user errors after the file was stored
- **WHEN** a valid photo is stored and saving the user record raises an error
- **THEN** the newly stored file is deleted before the error is reported, and the user record is unchanged

#### Scenario: Storage fails
- **WHEN** storing the re-encoded photo fails
- **THEN** the system shows "The photo could not be saved. Try again." and the user record is unchanged

### Requirement: A photo can be removed
The system SHALL let a user remove a photo, deleting its file and clearing the photo from the user record. Removing when there is no photo SHALL succeed without changes.

#### Scenario: Photo removed
- **WHEN** a user with a photo removes it
- **THEN** the photo file no longer exists, the user record has no photo, and a "photo removed" entry is added to the account activity

#### Scenario: Nothing to remove
- **WHEN** a user without a photo removes it
- **THEN** the system reports success and records no activity

### Requirement: Only permitted actors change a photo
The system SHALL let users change or remove only their own photo. An administrator MAY change or remove another user's photo, but never a superadmin's unless the administrator is a superadmin. The activity entry SHALL record who made the change.

#### Scenario: Admin changes another user's photo
- **WHEN** an admin uploads a photo for a regular user
- **THEN** the photo is saved and the activity entry's actor is the admin

#### Scenario: Admin targets a superadmin
- **WHEN** an admin uploads a photo for a superadmin
- **THEN** the system shows "You cannot change the photo of this user." and the superadmin's photo is unchanged

#### Scenario: User targets someone else
- **WHEN** a regular user removes another user's photo
- **THEN** the system refuses and the other user's photo is unchanged

### Requirement: Photos are served only to signed-in users
The system SHALL serve a stored photo as `image/webp` with a private, long-lived cache header and its length, only to signed-in users. It SHALL answer 404 when the user has no photo, its file is missing, or the id is not a user id.

#### Scenario: Signed-in user views a photo
- **WHEN** a signed-in user requests the photo of a user who has one
- **THEN** the response is the stored file, type `image/webp`, with `Cache-Control: private` and a `Content-Length` equal to the file size

#### Scenario: No photo
- **WHEN** a signed-in user requests the photo of a user without one
- **THEN** the response is 404

#### Scenario: Id that is not a user id
- **WHEN** a signed-in user requests `/user-photo/show/not-a-uuid`
- **THEN** the response is 404, not a server error

#### Scenario: Anonymous visitor
- **WHEN** a visitor who is not signed in requests a photo
- **THEN** the visitor is redirected to the login page

### Requirement: Deleting a user deletes their files
The system SHALL delete all stored files of a user, including the whole `users/<id>/` folder, once the deletion of that user commits its own transaction. A deletion that is rolled back SHALL keep the files. A failure to delete the files SHALL be logged and SHALL NOT undo or fail the completed deletion.

#### Scenario: User with a photo deleted
- **WHEN** a user who has a photo is deleted
- **THEN** the photo file and the folder `users/<id>/` no longer exist

#### Scenario: User deletion rolled back
- **WHEN** a user deletion runs inside a transaction that is rolled back
- **THEN** the user's photo file still exists

#### Scenario: Files cannot be deleted
- **WHEN** a user is deleted and the storage refuses to delete their folder
- **THEN** the user stays deleted and an error naming the user id is logged
