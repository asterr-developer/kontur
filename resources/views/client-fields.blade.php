<label>Имя или организация<input name="name" required maxlength="120" value="{{ old('name', $entry?->name) }}"></label>
<label>Телефон<input type="tel" name="phone" maxlength="40" value="{{ old('phone', $entry?->phone) }}"></label>
<label>Электронная почта<input type="email" name="email" maxlength="180" value="{{ old('email', $entry?->email) }}"></label>
